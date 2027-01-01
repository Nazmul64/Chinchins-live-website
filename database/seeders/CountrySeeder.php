<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Services\CountryService;
use Illuminate\Database\Seeder;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $base = CountryService::all();

        // Additional UN countries & territories so all 195+ world countries are present in Admin Panel
        $extra = [
            ['name' => 'Albania', 'code' => 'AL', 'iso3' => 'ALB', 'flag' => '🇦🇱', 'dial_code' => '+355'],
            ['name' => 'Andorra', 'code' => 'AD', 'iso3' => 'AND', 'flag' => '🇦🇩', 'dial_code' => '+376'],
            ['name' => 'Angola', 'code' => 'AO', 'iso3' => 'AGO', 'flag' => '🇦🇴', 'dial_code' => '+244'],
            ['name' => 'Antigua and Barbuda', 'code' => 'AG', 'iso3' => 'ATG', 'flag' => '🇦🇬', 'dial_code' => '+1-268'],
            ['name' => 'Bahamas', 'code' => 'BS', 'iso3' => 'BHS', 'flag' => '🇧🇸', 'dial_code' => '+1-242'],
            ['name' => 'Barbados', 'code' => 'BB', 'iso3' => 'BRB', 'flag' => '🇧🇧', 'dial_code' => '+1-246'],
            ['name' => 'Belarus', 'code' => 'BY', 'iso3' => 'BLR', 'flag' => '🇧🇾', 'dial_code' => '+375'],
            ['name' => 'Belize', 'code' => 'BZ', 'iso3' => 'BLZ', 'flag' => '🇧🇿', 'dial_code' => '+501'],
            ['name' => 'Benin', 'code' => 'BJ', 'iso3' => 'BEN', 'flag' => '🇧🇯', 'dial_code' => '+229'],
            ['name' => 'Bolivia', 'code' => 'BO', 'iso3' => 'BOL', 'flag' => '🇧🇴', 'dial_code' => '+591'],
            ['name' => 'Bosnia and Herzegovina', 'code' => 'BA', 'iso3' => 'BIH', 'flag' => '🇧🇦', 'dial_code' => '+387'],
            ['name' => 'Botswana', 'code' => 'BW', 'iso3' => 'BWA', 'flag' => '🇧🇼', 'dial_code' => '+267'],
            ['name' => 'Bulgaria', 'code' => 'BG', 'iso3' => 'BGR', 'flag' => '🇧🇬', 'dial_code' => '+359'],
            ['name' => 'Burkina Faso', 'code' => 'BF', 'iso3' => 'BFA', 'flag' => '🇧🇫', 'dial_code' => '+226'],
            ['name' => 'Burundi', 'code' => 'BI', 'iso3' => 'BDI', 'flag' => '🇧🇮', 'dial_code' => '+257'],
            ['name' => 'Cabo Verde', 'code' => 'CV', 'iso3' => 'CPV', 'flag' => '🇨🇻', 'dial_code' => '+238'],
            ['name' => 'Cameroon', 'code' => 'CM', 'iso3' => 'CMR', 'flag' => '🇨🇲', 'dial_code' => '+237'],
            ['name' => 'Central African Republic', 'code' => 'CF', 'iso3' => 'CAF', 'flag' => '🇨🇫', 'dial_code' => '+236'],
            ['name' => 'Chad', 'code' => 'TD', 'iso3' => 'TCD', 'flag' => '🇹🇩', 'dial_code' => '+235'],
            ['name' => 'Comoros', 'code' => 'KM', 'iso3' => 'COM', 'flag' => '🇰🇲', 'dial_code' => '+269'],
            ['name' => 'Congo (Brazzaville)', 'code' => 'CG', 'iso3' => 'COG', 'flag' => '🇨🇬', 'dial_code' => '+242'],
            ['name' => 'Congo (Kinshasa)', 'code' => 'CD', 'iso3' => 'COD', 'flag' => '🇨🇩', 'dial_code' => '+243'],
            ['name' => 'Costa Rica', 'code' => 'CR', 'iso3' => 'CRI', 'flag' => '🇨🇷', 'dial_code' => '+506'],
            ['name' => 'Croatia', 'code' => 'HR', 'iso3' => 'HRV', 'flag' => '🇭🇷', 'dial_code' => '+385'],
            ['name' => 'Cuba', 'code' => 'CU', 'iso3' => 'CUB', 'flag' => '🇨🇺', 'dial_code' => '+53'],
            ['name' => 'Cyprus', 'code' => 'CY', 'iso3' => 'CYP', 'flag' => '🇨🇾', 'dial_code' => '+357'],
            ['name' => 'Djibouti', 'code' => 'DJ', 'iso3' => 'DJI', 'flag' => '🇩🇯', 'dial_code' => '+253'],
            ['name' => 'Dominica', 'code' => 'DM', 'iso3' => 'DMA', 'flag' => '🇩🇲', 'dial_code' => '+1-767'],
            ['name' => 'Dominican Republic', 'code' => 'DO', 'iso3' => 'DOM', 'flag' => '🇩🇴', 'dial_code' => '+1-809'],
            ['name' => 'El Salvador', 'code' => 'SV', 'iso3' => 'SLV', 'flag' => '🇸🇻', 'dial_code' => '+503'],
            ['name' => 'Equatorial Guinea', 'code' => 'GQ', 'iso3' => 'GNQ', 'flag' => '🇬🇶', 'dial_code' => '+240'],
            ['name' => 'Eritrea', 'code' => 'ER', 'iso3' => 'ERI', 'flag' => '🇪🇷', 'dial_code' => '+291'],
            ['name' => 'Estonia', 'code' => 'EE', 'iso3' => 'EST', 'flag' => '🇪🇪', 'dial_code' => '+372'],
            ['name' => 'Eswatini', 'code' => 'SZ', 'iso3' => 'SWZ', 'flag' => '🇸🇿', 'dial_code' => '+268'],
            ['name' => 'Ethiopia', 'code' => 'ET', 'iso3' => 'ETH', 'flag' => '🇪🇹', 'dial_code' => '+251'],
            ['name' => 'Fiji', 'code' => 'FJ', 'iso3' => 'FJI', 'flag' => '🇫🇯', 'dial_code' => '+679'],
            ['name' => 'Gabon', 'code' => 'GA', 'iso3' => 'GAB', 'flag' => '🇬🇦', 'dial_code' => '+241'],
            ['name' => 'Gambia', 'code' => 'GM', 'iso3' => 'GMB', 'flag' => '🇬🇲', 'dial_code' => '+220'],
            ['name' => 'Ghana', 'code' => 'GH', 'iso3' => 'GHA', 'flag' => '🇬🇭', 'dial_code' => '+233'],
            ['name' => 'Grenada', 'code' => 'GD', 'iso3' => 'GRD', 'flag' => '🇬🇩', 'dial_code' => '+1-473'],
            ['name' => 'Guatemala', 'code' => 'GT', 'iso3' => 'GTM', 'flag' => '🇬🇹', 'dial_code' => '+502'],
            ['name' => 'Guinea', 'code' => 'GN', 'iso3' => 'GIN', 'flag' => '🇬🇳', 'dial_code' => '+224'],
            ['name' => 'Guinea-Bissau', 'code' => 'GW', 'iso3' => 'GNB', 'flag' => '🇬🇼', 'dial_code' => '+245'],
            ['name' => 'Guyana', 'code' => 'GY', 'iso3' => 'GUY', 'flag' => '🇬🇾', 'dial_code' => '+592'],
            ['name' => 'Haiti', 'code' => 'HT', 'iso3' => 'HTI', 'flag' => '🇭🇹', 'dial_code' => '+509'],
            ['name' => 'Honduras', 'code' => 'HN', 'iso3' => 'HND', 'flag' => '🇭🇳', 'dial_code' => '+504'],
            ['name' => 'Iceland', 'code' => 'IS', 'iso3' => 'ISL', 'flag' => '🇮🇸', 'dial_code' => '+354'],
            ['name' => 'Israel', 'code' => 'IL', 'iso3' => 'ISR', 'flag' => '🇮🇱', 'dial_code' => '+972'],
            ['name' => 'Ivory Coast', 'code' => 'CI', 'iso3' => 'CIV', 'flag' => '🇨🇮', 'dial_code' => '+225'],
            ['name' => 'Jamaica', 'code' => 'JM', 'iso3' => 'JAM', 'flag' => '🇯🇲', 'dial_code' => '+1-876'],
            ['name' => 'Kiribati', 'code' => 'KI', 'iso3' => 'KIR', 'flag' => '🇰🇮', 'dial_code' => '+686'],
            ['name' => 'Kosovo', 'code' => 'XK', 'iso3' => 'XKX', 'flag' => '🇽🇰', 'dial_code' => '+383'],
            ['name' => 'Latvia', 'code' => 'LV', 'iso3' => 'LVA', 'flag' => '🇱🇻', 'dial_code' => '+371'],
            ['name' => 'Lesotho', 'code' => 'LS', 'iso3' => 'LSO', 'flag' => '🇱🇸', 'dial_code' => '+266'],
            ['name' => 'Liberia', 'code' => 'LR', 'iso3' => 'LBR', 'flag' => '🇱🇷', 'dial_code' => '+231'],
            ['name' => 'Libya', 'code' => 'LY', 'iso3' => 'LBY', 'flag' => '🇱🇾', 'dial_code' => '+218'],
            ['name' => 'Liechtenstein', 'code' => 'LI', 'iso3' => 'LIE', 'flag' => '🇱🇮', 'dial_code' => '+423'],
            ['name' => 'Lithuania', 'code' => 'LT', 'iso3' => 'LTU', 'flag' => '🇱🇹', 'dial_code' => '+370'],
            ['name' => 'Luxembourg', 'code' => 'LU', 'iso3' => 'LUX', 'flag' => '🇱🇺', 'dial_code' => '+352'],
            ['name' => 'Madagascar', 'code' => 'MG', 'iso3' => 'MDG', 'flag' => '🇲🇬', 'dial_code' => '+261'],
            ['name' => 'Malawi', 'code' => 'MW', 'iso3' => 'MWI', 'flag' => '🇲🇼', 'dial_code' => '+265'],
            ['name' => 'Mali', 'code' => 'ML', 'iso3' => 'MLI', 'flag' => '🇲🇱', 'dial_code' => '+223'],
            ['name' => 'Malta', 'code' => 'MT', 'iso3' => 'MLT', 'flag' => '🇲🇹', 'dial_code' => '+356'],
            ['name' => 'Marshall Islands', 'code' => 'MH', 'iso3' => 'MHL', 'flag' => '🇲🇭', 'dial_code' => '+692'],
            ['name' => 'Mauritania', 'code' => 'MR', 'iso3' => 'MRT', 'flag' => '🇲🇷', 'dial_code' => '+222'],
            ['name' => 'Mauritius', 'code' => 'MU', 'iso3' => 'MUS', 'flag' => '🇲🇺', 'dial_code' => '+230'],
            ['name' => 'Micronesia', 'code' => 'FM', 'iso3' => 'FSM', 'flag' => '🇫🇲', 'dial_code' => '+691'],
            ['name' => 'Moldova', 'code' => 'MD', 'iso3' => 'MDA', 'flag' => '🇲🇩', 'dial_code' => '+373'],
            ['name' => 'Monaco', 'code' => 'MC', 'iso3' => 'MCO', 'flag' => '🇲🇨', 'dial_code' => '+377'],
            ['name' => 'Montenegro', 'code' => 'ME', 'iso3' => 'MNE', 'flag' => '🇲🇪', 'dial_code' => '+382'],
            ['name' => 'Mozambique', 'code' => 'MZ', 'iso3' => 'MOZ', 'flag' => '🇲🇿', 'dial_code' => '+258'],
            ['name' => 'Namibia', 'code' => 'NA', 'iso3' => 'NAM', 'flag' => '🇳🇦', 'dial_code' => '+264'],
            ['name' => 'Nauru', 'code' => 'NR', 'iso3' => 'NRU', 'flag' => '🇳🇷', 'dial_code' => '+674'],
            ['name' => 'Nicaragua', 'code' => 'NI', 'iso3' => 'NIC', 'flag' => '🇳🇮', 'dial_code' => '+505'],
            ['name' => 'Niger', 'code' => 'NE', 'iso3' => 'NER', 'flag' => '🇳🇪', 'dial_code' => '+227'],
            ['name' => 'North Korea', 'code' => 'KP', 'iso3' => 'PRK', 'flag' => '🇰🇵', 'dial_code' => '+850'],
            ['name' => 'North Macedonia', 'code' => 'MK', 'iso3' => 'MKD', 'flag' => '🇲🇰', 'dial_code' => '+389'],
            ['name' => 'Palau', 'code' => 'PW', 'iso3' => 'PLW', 'flag' => '🇵🇼', 'dial_code' => '+680'],
            ['name' => 'Palestine', 'code' => 'PS', 'iso3' => 'PSE', 'flag' => '🇵🇸', 'dial_code' => '+970'],
            ['name' => 'Panama', 'code' => 'PA', 'iso3' => 'PAN', 'flag' => '🇵🇦', 'dial_code' => '+507'],
            ['name' => 'Papua New Guinea', 'code' => 'PG', 'iso3' => 'PNG', 'flag' => '🇵🇬', 'dial_code' => '+675'],
            ['name' => 'Paraguay', 'code' => 'PY', 'iso3' => 'PRY', 'flag' => '🇵🇾', 'dial_code' => '+595'],
            ['name' => 'Puerto Rico', 'code' => 'PR', 'iso3' => 'PRI', 'flag' => '🇵🇷', 'dial_code' => '+1-787'],
            ['name' => 'Rwanda', 'code' => 'RW', 'iso3' => 'RWA', 'flag' => '🇷🇼', 'dial_code' => '+250'],
            ['name' => 'Saint Kitts and Nevis', 'code' => 'KN', 'iso3' => 'KNA', 'flag' => '🇰🇳', 'dial_code' => '+1-869'],
            ['name' => 'Saint Lucia', 'code' => 'LC', 'iso3' => 'LCA', 'flag' => '🇱🇨', 'dial_code' => '+1-758'],
            ['name' => 'Saint Vincent and the Grenadines', 'code' => 'VC', 'iso3' => 'VCT', 'flag' => '🇻🇨', 'dial_code' => '+1-784'],
            ['name' => 'Samoa', 'code' => 'WS', 'iso3' => 'WSM', 'flag' => '🇼🇸', 'dial_code' => '+685'],
            ['name' => 'San Marino', 'code' => 'SM', 'iso3' => 'SMR', 'flag' => '🇸🇲', 'dial_code' => '+378'],
            ['name' => 'Sao Tome and Principe', 'code' => 'ST', 'iso3' => 'STP', 'flag' => '🇸🇹', 'dial_code' => '+239'],
            ['name' => 'Senegal', 'code' => 'SN', 'iso3' => 'SEN', 'flag' => '🇸🇳', 'dial_code' => '+221'],
            ['name' => 'Serbia', 'code' => 'RS', 'iso3' => 'SRB', 'flag' => '🇷🇸', 'dial_code' => '+381'],
            ['name' => 'Seychelles', 'code' => 'SC', 'iso3' => 'SYC', 'flag' => '🇸🇨', 'dial_code' => '+248'],
            ['name' => 'Sierra Leone', 'code' => 'SL', 'iso3' => 'SLE', 'flag' => '🇸🇱', 'dial_code' => '+232'],
            ['name' => 'Slovakia', 'code' => 'SK', 'iso3' => 'SVK', 'flag' => '🇸🇰', 'dial_code' => '+421'],
            ['name' => 'Slovenia', 'code' => 'SI', 'iso3' => 'SVN', 'flag' => '🇸🇮', 'dial_code' => '+386'],
            ['name' => 'Solomon Islands', 'code' => 'SB', 'iso3' => 'SLB', 'flag' => '🇸🇧', 'dial_code' => '+677'],
            ['name' => 'Somalia', 'code' => 'SO', 'iso3' => 'SOM', 'flag' => '🇸🇴', 'dial_code' => '+252'],
            ['name' => 'South Sudan', 'code' => 'SS', 'iso3' => 'SSD', 'flag' => '🇸🇸', 'dial_code' => '+211'],
            ['name' => 'Sudan', 'code' => 'SD', 'iso3' => 'SDN', 'flag' => '🇸🇩', 'dial_code' => '+249'],
            ['name' => 'Suriname', 'code' => 'SR', 'iso3' => 'SUR', 'flag' => '🇸🇷', 'dial_code' => '+597'],
            ['name' => 'Syria', 'code' => 'SY', 'iso3' => 'SYR', 'flag' => '🇸🇾', 'dial_code' => '+963'],
            ['name' => 'Tanzania', 'code' => 'TZ', 'iso3' => 'TZA', 'flag' => '🇹🇿', 'dial_code' => '+255'],
            ['name' => 'Timor-Leste', 'code' => 'TL', 'iso3' => 'TLS', 'flag' => '🇹🇱', 'dial_code' => '+670'],
            ['name' => 'Togo', 'code' => 'TG', 'iso3' => 'TGO', 'flag' => '🇹🇬', 'dial_code' => '+228'],
            ['name' => 'Tonga', 'code' => 'TO', 'iso3' => 'TON', 'flag' => '🇹🇴', 'dial_code' => '+676'],
            ['name' => 'Trinidad and Tobago', 'code' => 'TT', 'iso3' => 'TTO', 'flag' => '🇹🇹', 'dial_code' => '+1-868'],
            ['name' => 'Tuvalu', 'code' => 'TV', 'iso3' => 'TUV', 'flag' => '🇹🇻', 'dial_code' => '+688'],
            ['name' => 'Uganda', 'code' => 'UG', 'iso3' => 'UGA', 'flag' => '🇺🇬', 'dial_code' => '+256'],
            ['name' => 'Uruguay', 'code' => 'UY', 'iso3' => 'URY', 'flag' => '🇺🇾', 'dial_code' => '+598'],
            ['name' => 'Vanuatu', 'code' => 'VU', 'iso3' => 'VUT', 'flag' => '🇻🇺', 'dial_code' => '+678'],
            ['name' => 'Vatican City', 'code' => 'VA', 'iso3' => 'VAT', 'flag' => '🇻🇦', 'dial_code' => '+379'],
            ['name' => 'Zambia', 'code' => 'ZM', 'iso3' => 'ZMB', 'flag' => '🇿🇲', 'dial_code' => '+260'],
            ['name' => 'Zimbabwe', 'code' => 'ZW', 'iso3' => 'ZWE', 'flag' => '🇿🇼', 'dial_code' => '+263'],
        ];

        $defaultActiveCodes = ['BD', 'IN', 'PK', 'PH', 'NP', 'ES', 'US'];
        $merged = array_merge($base, $extra);
        $order = 1;
        $seen = [];

        foreach ($merged as $c) {
            $code = strtoupper($c['code']);
            if (isset($seen[$code])) continue;
            $seen[$code] = true;

            Country::updateOrCreate(
                ['code' => $code],
                [
                    'name'       => $c['name'],
                    'iso3'       => $c['iso3'] ?? null,
                    'flag'       => $c['flag'] ?? '🌐',
                    'dial_code'  => $c['dial_code'] ?? '+',
                    'is_active'  => in_array($code, $defaultActiveCodes, true),
                    'sort_order' => $order++,
                ]
            );
        }
    }
}
