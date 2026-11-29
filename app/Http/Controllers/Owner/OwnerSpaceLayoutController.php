<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Models\Space;
use App\Models\SpaceLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OwnerSpaceLayoutController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:100',
            'space_id' => 'nullable|integer|min:1',
        ]);

        $search = $filters['search'] ?? '';
        $spaceId = $filters['space_id'] ?? null;
        $query = $this->ownerLayouts()->with(['space', 'eventTypes']);

        if ($search !== '') {
            $query->where('name', 'like', '%' . $search . '%');
        }

        if ($spaceId !== null) {
            $query->where('space_id', $spaceId);
        }

        $layouts = $query->orderBy('name')->orderBy('id')->paginate(6)->withQueryString();
        $spaces = $this->ownerSpaces()->orderBy('name')->get(['id', 'name']);

        return view('owner.space-layouts.index', compact('layouts', 'spaces', 'search', 'spaceId'));
    }

    public function create()
    {
        $spaces = $this->ownerSpaces()->orderBy('name')->get(['id', 'name', 'capacity']);
        $eventTypes = EventType::orderBy('name')->get(['id', 'name']);

        return view('owner.space-layouts.create', compact('spaces', 'eventTypes'));
    }

    public function store(Request $request)
    {
        $this->saveLayout($request, new SpaceLayout());

        return redirect()->route('owner.space-layouts.index');
    }

    public function show(string $id)
    {
        $layout = $this->ownerLayouts()->with(['space', 'eventTypes'])->findOrFail($id);

        return view('owner.space-layouts.show', compact('layout'));
    }

    public function edit(string $id)
    {
        $layout = $this->ownerLayouts()->findOrFail($id);
        $spaces = $this->ownerSpaces()->orderBy('name')->get(['id', 'name', 'capacity']);
        $eventTypes = EventType::orderBy('name')->get(['id', 'name']);

        return view('owner.space-layouts.edit', compact('layout', 'spaces', 'eventTypes'));
    }

    public function update(Request $request, string $id)
    {
        $this->saveLayout($request, $this->ownerLayouts()->findOrFail($id));

        return redirect()->route('owner.space-layouts.index');
    }

    public function destroy(string $id)
    {
        $layout = $this->ownerLayouts()->findOrFail($id);

        $layout->getConnection()->transaction(function () use ($id) {
            $layout = $this->ownerLayouts()->lockForUpdate()->findOrFail($id);

            if ($layout->getConnection()->table('booking_details')->where('space_layout_id', $id)->exists()) {
                throw ValidationException::withMessages([
                    'layout' => 'This layout is used in a booking and cannot be deleted.',
                ]);
            }
             $layout->eventTypes()->detach();
            $layout->delete();
        });

        return redirect()->route('owner.space-layouts.index');
    }

    private function ownerSpaces()
    {
        return Space::whereRelation('venue', 'owner_id', Auth::id());
    }

    private function ownerLayouts()
    {
        return SpaceLayout::whereRelation('space.venue', 'owner_id', Auth::id());
    }

    private function saveLayout(Request $request, SpaceLayout $layout): void
    {
        $data = $request->validate([
            'space_id' => 'required|integer|min:1',
            'type' => ['required', Rule::in(array_keys(SpaceLayout::TYPES))],
            'custom_name' => ['nullable', 'required_if:type,' . SpaceLayout::CUSTOM_TYPE, 'string', 'max:60'],
            'capacity' => 'required|integer|min:1',
            'event_type_ids' => 'required|array|min:1',
            'event_type_ids.*' => 'required|integer|distinct|exists:event_types,id',
        ], [
            'type.required' => 'Choose a layout type.',
            'type.in' => 'Choose a layout type from the list.',
            'custom_name.required_if' => 'Write a name for the "Other" layout.',
        ]);

        $space = $this->ownerSpaces()->find($data['space_id']);

        if (!$space) {
            throw ValidationException::withMessages([
                'space_id' => 'Choose a space that belongs to your venues.',
            ]);
        }

        // Stored name stays "<space name> <type>" (names are unique site-wide); guests see the type label.
        $label = $data['type'] === SpaceLayout::CUSTOM_TYPE
            ? trim(preg_replace('/\s+/', ' ', $data['custom_name']))
            : SpaceLayout::TYPES[$data['type']];
        $data['name'] = $space->name . ' ' . $label;

        if (mb_strlen($data['name']) > 100) {
            throw ValidationException::withMessages([
                'custom_name' => 'The space name and layout name together are too long. Use a shorter layout name.',
            ]);
        }

        $taken = SpaceLayout::query()
            ->where('name', $data['name'])
            ->when($layout->exists, fn ($query) => $query->whereKeyNot($layout->id))
            ->first();

        if ($taken) {
            throw ValidationException::withMessages([
                'type' => (string) $taken->space_id === (string) $space->id
                    ? 'This space already has a ' . $label . ' layout. Edit that layout instead.'
                    : 'Another layout already uses the name "' . $data['name'] . '". Choose "Other" and give it a different name.',
            ]);
        }

        if ($data['capacity'] > $space->capacity) {
            throw ValidationException::withMessages([
                'capacity' => 'Layout capacity cannot exceed the space capacity of ' . $space->capacity . '.',
            ]);
        }

        $layout->getConnection()->transaction(function () use ($layout, $data) {
            if ($layout->exists) {
                $layout = $this->ownerLayouts()->lockForUpdate()->findOrFail($layout->id);

                if ((string) $layout->space_id !== (string) $data['space_id']
                    && $layout->getConnection()->table('booking_details')->where('space_layout_id', $layout->id)->exists()) {
                    throw ValidationException::withMessages([
                        'space_id' => 'A layout used in a booking cannot move to another space.',
                    ]);
                }
            }

            $layout->space_id = $data['space_id'];
            $layout->name = $data['name'];
            $layout->type = $data['type'];
            $layout->capacity = $data['capacity'];
            $layout->save();
            $layout->eventTypes()->sync($data['event_type_ids']);
        });
    }
}
