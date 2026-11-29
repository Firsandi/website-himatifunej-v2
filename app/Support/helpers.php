<?php

use Carbon\Carbon;

if (! function_exists('tgl_indo')) {
    /**
     * Format tanggal (dd-mm-yyyy atau Y-m-d) ke format Indonesia.
     */
    function tgl_indo(string|DateTimeInterface $tanggal): string
    {
        if ($tanggal instanceof DateTimeInterface) {
            return Carbon::instance($tanggal)->locale('id')->translatedFormat('d F Y');
        }

        return Carbon::parse($tanggal)->locale('id')->translatedFormat('d F Y');
    }
}

if (! function_exists('format_time_range')) {
    /**
     * Format rentang waktu ke bahasa Indonesia yang mudah dibaca.
     */
    function format_time_range(string|DateTimeInterface $start, string|DateTimeInterface $end): string
    {
        $startDt = $start instanceof DateTimeInterface ? Carbon::instance($start) : Carbon::parse($start);
        $endDt = $end instanceof DateTimeInterface ? Carbon::instance($end) : Carbon::parse($end);

        if ($startDt->isSameDay($endDt)) {
            return $startDt->format('H:i').' - '.$endDt->format('H:i').', '.$startDt->locale('id')->translatedFormat('d F Y');
        }

        return $startDt->locale('id')->translatedFormat('H:i, d F Y')
            .' sampai dengan '
            .$endDt->locale('id')->translatedFormat('H:i, d F Y');
    }
}
