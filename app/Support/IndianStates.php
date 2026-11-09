<?php

namespace App\Support;

class IndianStates
{
    /**
     * GST state options as stored/displayed in Odoo (Name-Code).
     *
     * @return array<string, string> value => label
     */
    public static function options(): array
    {
        $labels = [
            'Andaman & Nicobar Islands-35',
            'Andhra Pradesh (New)-37',
            'Andhra Pradesh (Old)-28',
            'Arunachal Pradesh-12',
            'Assam-18',
            'Bihar-10',
            'CENTRE JURISDICTION-99',
            'Chandigarh-04',
            'Chhattisgarh-22',
            'Dadra & Nagar Haveli-26',
            'Daman & Diu-25',
            'Delhi-07',
            'Goa-30',
            'Gujarat-24',
            'Haryana-06',
            'Himachal Pradesh-02',
            'Jammu & Kashmir-01',
            'Jharkhand-20',
            'Karnataka-29',
            'Kerala-32',
            'LADAKH (NEWLY ADDED)-38',
            'Lakshadweep-31',
            'Madhya Pradesh-23',
            'Maharashtra-27',
            'Manipur-14',
            'Meghalaya-17',
            'Mizoram-15',
            'Nagaland-13',
            'Odisha-21',
            'OTHER TERRITORY-97',
            'Puducherry-34',
            'Punjab-03',
            'Rajasthan-08',
            'Sikkim-11',
            'Tamil Nadu-33',
            'Telengana-36',
            'Tripura-16',
            'Uttar Pradesh-09',
            'Uttarakhand-05',
            'West Bengal-19',
        ];

        return array_combine($labels, $labels);
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_keys(self::options());
    }

    /**
     * Plain state names (without GST code) for legacy compatibility.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        return array_values(array_unique(array_map(
            static fn (string $value): string => self::nameFrom($value) ?? $value,
            self::values()
        )));
    }

    public static function nameFrom(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^(.*)-(\d{2})$/', $value, $matches) === 1) {
            return trim($matches[1]);
        }

        return $value;
    }

    public static function codeFrom(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/-(\d{2})$/', $value, $matches) === 1) {
            return $matches[1];
        }

        foreach (self::values() as $option) {
            if (strcasecmp(self::nameFrom($option) ?? '', $value) === 0) {
                return self::codeFrom($option);
            }
        }

        return null;
    }

    /**
     * Normalize stored/submitted state to Odoo Name-Code form when possible.
     */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if (isset(self::options()[$value])) {
            return $value;
        }

        foreach (self::values() as $option) {
            if (strcasecmp(self::nameFrom($option) ?? '', $value) === 0) {
                return $option;
            }
        }

        return $value;
    }

    /**
     * Accepted validation values: Name-Code options plus legacy plain names.
     *
     * @return list<string>
     */
    public static function acceptedValues(): array
    {
        return array_values(array_unique([
            ...self::values(),
            ...self::names(),
        ]));
    }
}
