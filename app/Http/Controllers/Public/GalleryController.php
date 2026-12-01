<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use Carbon\Carbon;

class GalleryController extends Controller
{
    public function index()
    {
        // 1. Traemos las imágenes con su actividad y el día de esa actividad
        $allImages = Gallery::with(['activity.scheduleDay'])
            ->orderBy('created_at', 'desc')
            ->get();

        // 2. Agrupamos por la fecha del evento (si tiene actividad), o por la fecha de subida (si no tiene)
        $imagesByDate = $allImages->groupBy(function($item) {
            if ($item->activity && $item->activity->scheduleDay) {
                // Usamos la fecha del cronograma
                return $item->activity->scheduleDay->date;
            }
            // Si no se asignó un tema, usamos la fecha en que se subió
            return Carbon::parse($item->created_at)->format('Y-m-d');
        });

        // 3. Ordenamos las fechas cronológicamente
        $sortedDates = $imagesByDate->keys()->sort();

        $groupedGallery = [];
        $dayCounter = 1;

        foreach ($sortedDates as $date) {
            $groupedGallery[] = [
                'day_number' => $dayCounter,
                'date_formatted' => Carbon::parse($date)->translatedFormat('l, d \d\e F'), // Ej: Lunes, 30 de Noviembre
                'images' => $imagesByDate[$date]
            ];
            $dayCounter++;
        }

        return view('public.gallery.index', compact('groupedGallery'));
    }
}
