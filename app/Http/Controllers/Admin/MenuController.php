<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dish;
use App\Models\MealChange;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/** Admin → Menu & Meals: dishes and the weekly menu. */
class MenuController extends Controller
{
    public function index(Request $request)
    {
        $items = MenuItem::with('dish')->orderByDesc('is_default')->orderBy('sort')->get()->groupBy(fn ($i) => $i->day . '.' . $i->slot);
        $editDish = $request->query('dish') ? Dish::find($request->query('dish')) : null;

        return view('admin.menu', [
            'items'    => $items,
            'dishes'   => Dish::orderBy('name')->get(),
            'editDish' => $editDish,
            'swapped'  => MealChange::with('dish')->where('type', 'swap')->where('created_at', '>=', now()->subDays(30))
                ->get()->groupBy('dish_id')->map(fn ($g) => ['dish' => $g->first()->dish?->name, 'count' => $g->count()])
                ->sortByDesc('count')->take(5),
            'images'   => collect(File::files(public_path('assets/img')))->map->getFilename()
                ->filter(fn ($f) => preg_match('/\.(jpe?g|png|webp)$/i', $f) && ! in_array($f, ['logo.png', 'poster.jpg']))->values(),
        ]);
    }

    public function storeDish(Request $request)
    {
        Dish::create($this->dishData($request));

        return back()->with('status', __('Dish added'));
    }

    public function updateDish(Request $request, Dish $dish)
    {
        $dish->update($this->dishData($request, $dish));

        return redirect()->route('admin.menu')->with('status', __('Dish updated'));
    }

    public function destroyDish(Dish $dish)
    {
        if (MealChange::where('dish_id', $dish->id)->exists()) {
            $dish->update(['active' => false]);

            return back()->with('status', __('Dish hidden (it is used in meal change history)'));
        }
        $dish->delete();

        return back()->with('status', __('Dish deleted'));
    }

    public function storeItem(Request $request)
    {
        $data = $request->validate([
            'day'     => 'required|integer|between:1,7',
            'slot'    => 'required|in:' . implode(',', array_keys(config('arusuvai.meal_slots'))),
            'dish_id' => 'required|exists:dishes,id',
        ]);
        $exists = MenuItem::where($data)->exists();
        if (! $exists) {
            $first = ! MenuItem::where(['day' => $data['day'], 'slot' => $data['slot']])->exists();
            MenuItem::create($data + ['is_default' => $first, 'sort' => (int) MenuItem::where(['day' => $data['day'], 'slot' => $data['slot']])->max('sort') + 1]);
        }

        return back()->with('status', $exists ? __('Already on the menu') : __('Added to the menu'));
    }

    public function makeDefault(MenuItem $menuItem)
    {
        MenuItem::where(['day' => $menuItem->day, 'slot' => $menuItem->slot])->update(['is_default' => false]);
        $menuItem->update(['is_default' => true]);

        return back()->with('status', __('Main dish updated'));
    }

    public function destroyItem(MenuItem $menuItem)
    {
        $wasDefault = $menuItem->is_default;
        $menuItem->delete();
        if ($wasDefault) {
            MenuItem::where(['day' => $menuItem->day, 'slot' => $menuItem->slot])->orderBy('sort')->first()?->update(['is_default' => true]);
        }

        return back()->with('status', __('Removed from the menu'));
    }

    private function dishData(Request $request, ?Dish $dish = null): array
    {
        $data = $request->validate([
            'name'      => 'required|string|max:150',
            'region'    => 'required|in:TN,KL',
            'food_type' => 'required|in:veg,nonveg',
            'image'     => 'nullable|string|max:190',
            'photo'     => 'nullable|image|max:3072',
        ]);
        $out = ['name' => $data['name'], 'region' => $data['region'], 'food_type' => $data['food_type'], 'active' => $request->boolean('active', true)];
        if ($request->hasFile('photo')) {
            $dir = public_path('uploads/dishes');
            File::ensureDirectoryExists($dir);
            $name = uniqid('dish_') . '.' . $request->file('photo')->extension();
            $request->file('photo')->move($dir, $name);
            $out['image'] = 'uploads/dishes/' . $name;
        } elseif (! empty($data['image'])) {
            $out['image'] = basename($data['image']);
        } elseif (! $dish) {
            $out['image'] = 'dosa.jpg';
        }

        return $out;
    }
}
