<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Treatment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TreatmentController extends Controller
{
    private const UPLOAD_DIR = 'uploads/treatments';

    public function __invoke(): Response
    {
        $treatments = Treatment::query()
            ->ordered()
            ->get()
            ->map(fn (Treatment $treatment) => $treatment->toFrontendArray())
            ->values()
            ->all();

        return Inertia::render('SuperAdmin/KelolaLayanan', [
            'treatments' => $treatments,
        ]);
    }

    /**
     * Store a newly created treatment/service.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTreatment($request);
        $imagePath = $request->hasFile('image') ? $this->storeImage($request->file('image')) : null;
        $nextOrder = (int) (Treatment::query()->max('sort_order') ?? 0) + 1;

        $treatment = Treatment::query()->create([
            'slug' => $this->resolveUniqueSlug($validated['title']),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'price_amount' => $validated['price_amount'],
            'duration_minutes' => $validated['duration_minutes'],
            'category' => $validated['category'],
            'age_groups' => $validated['age_groups'],
            'age_label' => $validated['age_label'],
            'benefits' => $validated['benefits'],
            'image_path' => $imagePath,
            'is_active' => $validated['is_active'],
            'sort_order' => $nextOrder,
        ]);

        return back()->with('success', "Layanan {$treatment->title} berhasil ditambahkan.");
    }

    /**
     * Update an existing treatment/service and optional uploaded image.
     */
    public function update(Request $request, Treatment $treatment): RedirectResponse
    {
        $validated = $this->validateTreatment($request);
        $imagePath = $treatment->image_path;

        if ($request->boolean('remove_image') && $imagePath) {
            $this->deleteStoredImage($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            $this->deleteStoredImage($imagePath);
            $imagePath = $this->storeImage($request->file('image'));
        }

        $treatment->update([
            'title' => $validated['title'],
            'description' => $validated['description'],
            'price_amount' => $validated['price_amount'],
            'duration_minutes' => $validated['duration_minutes'],
            'category' => $validated['category'],
            'age_groups' => $validated['age_groups'],
            'age_label' => $validated['age_label'],
            'benefits' => $validated['benefits'],
            'image_path' => $imagePath,
            'is_active' => $validated['is_active'],
        ]);

        return back()->with('success', "Layanan {$treatment->title} berhasil diperbarui.");
    }

    /**
     * Permanently delete multiple treatments along with their uploaded images.
     */
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:treatments,id'],
        ]);

        $treatments = Treatment::query()
            ->whereIn('id', $validated['ids'])
            ->get(['id', 'image_path']);

        foreach ($treatments as $treatment) {
            $this->deleteStoredImage($treatment->image_path);
        }

        $deleted = Treatment::query()
            ->whereIn('id', $validated['ids'])
            ->delete();

        return back()->with('success', "{$deleted} layanan dihapus.");
    }

    /**
     * Delete a treatment/service permanently along with its uploaded image.
     */
    public function destroy(Treatment $treatment): RedirectResponse
    {
        $title = $treatment->title;
        $this->deleteStoredImage($treatment->image_path);
        $treatment->delete();

        return back()->with('success', "Layanan {$title} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTreatment(Request $request): array
    {
        $benefitsInput = $request->input('benefits', []);
        if (is_string($benefitsInput)) {
            $benefitsInput = preg_split('/\r\n|\r|\n/', $benefitsInput) ?: [];
        }
        $normalizedBenefits = is_array($benefitsInput)
            ? array_values(array_filter(array_map(fn ($item) => trim((string) $item), $benefitsInput), fn ($item) => $item !== ''))
            : [];

        $ageGroupsInput = $request->input('age_groups', []);
        $normalizedAgeGroups = is_array($ageGroupsInput)
            ? array_values(array_unique(array_filter(array_map(fn ($item) => trim((string) $item), $ageGroupsInput), fn ($item) => $item !== '')))
            : [];

        $request->merge([
            'title' => is_string($request->input('title')) ? trim($request->input('title')) : $request->input('title'),
            'description' => is_string($request->input('description')) ? trim($request->input('description')) : $request->input('description'),
            'category' => is_string($request->input('category')) ? trim($request->input('category')) : $request->input('category'),
            'age_groups' => $normalizedAgeGroups,
            'age_label' => is_string($request->input('age_label')) ? trim($request->input('age_label')) : $request->input('age_label'),
            'benefits' => $normalizedBenefits,
        ]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:1500'],
            'price_amount' => ['required', 'integer', 'min:1000', 'max:50000000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:600'],
            'category' => ['required', 'string', 'max:60'],
            'age_groups' => ['required', 'array', 'min:1'],
            'age_groups.*' => ['required', 'string', 'max:60'],
            'age_label' => ['required', 'string', 'max:80'],
            'benefits' => ['required', 'array', 'min:1'],
            'benefits.*' => ['required', 'string', 'max:300'],
            'is_active' => ['nullable', 'boolean'],
            'remove_image' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'title.required' => 'Nama layanan wajib diisi.',
            'description.required' => 'Deskripsi layanan wajib diisi.',
            'price_amount.required' => 'Harga layanan wajib diisi.',
            'price_amount.min' => 'Harga layanan minimal Rp 1.000.',
            'duration_minutes.required' => 'Durasi layanan wajib diisi.',
            'duration_minutes.min' => 'Durasi layanan minimal 5 menit.',
            'category.required' => 'Kategori layanan wajib dipilih.',
            'age_groups.required' => 'Pilih minimal satu kelompok usia.',
            'age_groups.min' => 'Pilih minimal satu kelompok usia.',
            'age_label.required' => 'Label usia wajib diisi.',
            'benefits.required' => 'Isi minimal satu manfaat atau rincian layanan.',
            'benefits.min' => 'Isi minimal satu manfaat atau rincian layanan.',
            'image.image' => 'File yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        return [
            ...$validated,
            'price_amount' => (int) $validated['price_amount'],
            'duration_minutes' => (int) $validated['duration_minutes'],
            'age_groups' => array_values(array_unique($validated['age_groups'])),
            'benefits' => array_values($validated['benefits']),
            'is_active' => array_key_exists('is_active', $validated) ? (bool) $validated['is_active'] : true,
        ];
    }

    private function resolveUniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'layanan';
        $slug = $base;
        $counter = 2;

        while (Treatment::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    private function storeImage(UploadedFile $file): string
    {
        $directory = public_path(self::UPLOAD_DIR);
        File::ensureDirectoryExists($directory);

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $filename = Str::uuid().'.'.$extension;
        $file->move($directory, $filename);

        return self::UPLOAD_DIR.'/'.$filename;
    }

    private function deleteStoredImage(?string $path): void
    {
        if (! is_string($path) || ! Str::startsWith($path, self::UPLOAD_DIR.'/')) {
            return;
        }

        $fullPath = public_path($path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}

