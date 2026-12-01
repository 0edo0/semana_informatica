<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\Activity;
use Illuminate\Http\Request;
use Cloudinary\Cloudinary;
use Exception;
use Carbon\Carbon;

class GalleryController extends Controller
{
    private function cloudinary()
    {
        return new Cloudinary(env('CLOUDINARY_URL'));
    }

    public function index(Request $request)
    {
        // 1. Obtener las fechas únicas en las que se han subido fotos para el select
        $availableDates = Gallery::selectRaw('DATE(created_at) as date')
            ->groupBy('date')
            ->orderBy('date', 'desc')
            ->pluck('date');

        // 2. Consulta base
        $query = Gallery::with('activity');

        // 3. Filtro por fecha (si el usuario selecciona una)
        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        // 4. Paginación: ordenamos por fecha descendente
        $galleries = $query->latest()->paginate(12)->withQueryString();
        
        $activities = Activity::orderBy('title')->get();

        return view('admin.gallery.index', compact('galleries', 'activities', 'availableDates'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'image' => 'required|image|max:5120',
            'title' => 'nullable|string|max:255',
            'activity_id' => 'nullable|exists:activities,id'
        ]);

        try {
            $cloudinary = $this->cloudinary();
            
            $result = $cloudinary->uploadApi()->upload(
                $request->file('image')->getRealPath(),
                [
                    'folder' => 'semana_informatica',
                    'upload_preset' => env('CLOUDINARY_UPLOAD_PRESET')
                ]
            );

            Gallery::create([
                'title' => $request->title,
                'activity_id' => $request->activity_id,
                'image_url' => $result['secure_url'],
                'public_id' => $result['public_id']
            ]);

            return redirect()->route('admin.gallery.index')->with('success', 'Imagen subida correctamente.');

        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al subir la imagen: ' . $e->getMessage());
        }
    }

    public function destroy(Gallery $gallery)
    {
        try {
            if ($gallery->public_id) {
                $this->cloudinary()->uploadApi()->destroy($gallery->public_id);
            }
            $gallery->delete();
            return redirect()->back()->with('success', 'Imagen eliminada correctamente.');
        } catch (Exception $e) {
            return redirect()->back()->with('error', 'Error al eliminar la imagen: ' . $e->getMessage());
        }
    }
}