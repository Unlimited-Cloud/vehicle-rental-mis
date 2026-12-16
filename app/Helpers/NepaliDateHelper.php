<?php

namespace App\Helpers;

use App\Models\NepaliDateCache;
use Illuminate\Support\Facades\Http;

use Illuminate\Support\Facades\Log;
use Jeeven\NepaliDateConverter\Facades\NepaliDate;


use Carbon\Carbon;

class NepaliDateHelper
{
    /**
     * Convert English date to Nepali using Hamro Patro API
     */
    // public static function convertToNepali($englishDate)
    // {
    //     try {
    //         // Format date
    //         if ($englishDate instanceof Carbon) {
    //             $formattedDate = $englishDate->format('Y-m-d');
    //             $date = $englishDate;
    //         } else {
    //             $date = Carbon::parse($englishDate);
    //             $formattedDate = $date->format('Y-m-d');
    //         }

    //         // Check if already in database
    //         $cached = NepaliDateCache::where('english_date', $formattedDate)->first();

    //         if ($cached) {
    //             return [
    //                 'nepali' => $cached->nepali_date,
    //                 'year'   => $cached->nepali_year,
    //                 'month'  => $cached->nepali_month,
    //                 'day'    => $cached->nepali_day,
    //             ];
    //         }

    //         // Not in database, call API
    //         $response = Http::asForm()->post(
    //             'https://www.hamropatro.com/getMethod.php',
    //             [
    //                 'actionName'     => 'wdconverter',
    //                 'datefield'      => $formattedDate,
    //                 'convert_option' => 'eng_to_nep',
    //             ]
    //         );


    //         if ($response->successful()) {
    //             $raw = trim($response->body());

    //             if (str_contains($raw, '|')) {
    //                 $parts = explode('|', $raw);
    //                 $nepaliPart = trim($parts[1]);
    //             } else {
    //                 $nepaliPart = $raw;
    //             }

    //             $nepaliPart = strip_tags($nepaliPart);
    //             $nepaliPart = preg_replace('/\s+/', ' ', $nepaliPart);
    //             $nepaliPart = trim($nepaliPart);

    //             $segments = explode(' ', $nepaliPart);

    //             $result = [
    //                 'nepali' => $nepaliPart,
    //                 'year'   => $segments[0] ?? '',
    //                 'month'  => $segments[1] ?? '',
    //                 'day'    => $segments[2] ?? '',
    //             ];


    //             // Save to database for next time
    //             NepaliDateCache::create([
    //                 'english_date' => $formattedDate,
    //                 'nepali_date' => $result['nepali'],
    //                 'nepali_year' => $result['year'],
    //                 'nepali_month' => $result['month'],
    //                 'nepali_day' => $result['day'],
    //                 'nepali_month_name' => $result['month'],
    //             ]);
    //             Log::info('Nepali date saved successfully! ID: ' . ($cached->id ?? 'No ID'));

    //             return $result;
    //         }
    //     } catch (\Exception $e) {
    //         Log::error('Nepali date conversion failed: ' . $e->getMessage());
    //     }

    //     return [
    //         'nepali' => '',
    //         'year'   => '',
    //         'month'  => '',
    //         'day'    => '',
    //     ];
    // }


    public static function convertToNepali($englishDate): ?array
    {
        $months = [
            1 => 'बैशाख',
            'जेठ',
            'असार',
            'साउन',
            'भदौ',
            'असोज',
            'कात्तिक',
            'मंसिर',
            'पुस',
            'माघ',
            'फागुन',
            'चैत',
        ];

        // Convert 0-9 to ०-९
        $toNepali = fn($number) => strtr((string) $number, [
            '0' => '०',
            '1' => '१',
            '2' => '२',
            '3' => '३',
            '4' => '४',
            '5' => '५',
            '6' => '६',
            '7' => '७',
            '8' => '८',
            '9' => '९',
        ]);

        try {
            $ad = Carbon::parse($englishDate)->format('Y-m-d');
            [$year, $month, $day] = explode('-', NepaliDate::adToBs($ad));

            $nepYear  = $toNepali($year);
            $nepMonth = $months[(int) $month];
            $nepDay   = $toNepali((int) $day);
            $display  = "{$nepYear} {$nepMonth} {$nepDay}";

            return [
                'nepali'    => $display,
                'display'   => $display,            // २०८३ पुस १
                'year'      => $nepYear,
                'month'     => $nepMonth,
                'day'       => $nepDay,
                'formatted' => "{$year}/{$month}/{$day}", // 2083/09/01
            ];
        } catch (\Throwable $e) {
            Log::error("Nepali date conversion failed for {$englishDate}: {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Convert English number to Nepali Unicode
     */
    public static function toNepaliNumber($number)
    {
        $englishNumbers = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $nepaliNumbers = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

        return str_replace($englishNumbers, $nepaliNumbers, (string)$number);
    }
}
