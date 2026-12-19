<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Texas cities and the places people name as cities (Katy, Cypress, The
 * Woodlands), for fields where a candidate picks where they want to work
 * (S23.11): brokerages match on the name, so it must be one they know.
 */
final class TexasCities
{
    /** @var list<string> */
    public const ALL = [
        'Abilene', 'Addison', 'Alamo Heights', 'Alice', 'Allen', 'Alpine', 'Alvin', 'Amarillo', 'Angleton', 'Anna', 'Argyle', 'Arlington',
        'Atascocita', 'Aubrey', 'Austin', 'Azle', 'Balch Springs', 'Bastrop', 'Bay City', 'Baytown', 'Beaumont', 'Bedford', 'Bee Cave', 'Bellaire',
        'Belton', 'Benbrook', 'Big Spring', 'Boerne', 'Borger', 'Brenham', 'Brownsville', 'Brownwood', 'Bryan', 'Buda', 'Burleson', 'Canyon',
        'Canyon Lake', 'Carrollton', 'Cedar Hill', 'Cedar Park', 'Celina', 'Channelview', 'Cibolo', 'Cleburne', 'College Station', 'Colleyville', 'Conroe', 'Converse',
        'Coppell', 'Copperas Cove', 'Corinth', 'Corpus Christi', 'Corsicana', 'Crowley', 'Cypress', 'Dallas', 'Deer Park', 'Del Rio', 'Denison', 'Denton',
        'DeSoto', 'Dickinson', 'Dripping Springs', 'Duncanville', 'Eagle Pass', 'Edinburg', 'El Paso', 'Ennis', 'Euless', 'Fair Oaks Ranch', 'Fairview', 'Farmers Branch',
        'Fate', 'Flower Mound', 'Forney', 'Fort Stockton', 'Fort Worth', 'Fredericksburg', 'Freeport', 'Friendswood', 'Frisco', 'Fulshear', 'Gainesville', 'Galveston',
        'Garland', 'Georgetown', 'Glenn Heights', 'Granbury', 'Grand Prairie', 'Grapevine', 'Greenville', 'Haltom City', 'Harker Heights', 'Harlingen', 'Heath', 'Helotes',
        'Hewitt', 'Highland Village', 'Horizon City', 'Horseshoe Bay', 'Houston', 'Humble', 'Huntsville', 'Hurst', 'Hutto', 'Irving', 'Jacksonville', 'Jersey Village',
        'Katy', 'Keller', 'Kemah', 'Kerrville', 'Killeen', 'Kingsville', 'Kyle', 'La Porte', 'Lago Vista', 'Lake Jackson', 'Lakeway', 'Lancaster',
        'Laredo', 'League City', 'Leander', 'Lewisville', 'Liberty Hill', 'Little Elm', 'Live Oak', 'Lockhart', 'Longview', 'Lubbock', 'Lucas', 'Lufkin',
        'Magnolia', 'Manor', 'Mansfield', 'Marble Falls', 'Marshall', 'McAllen', 'McKinney', 'Melissa', 'Mesquite', 'Midland', 'Midlothian', 'Mission',
        'Missouri City', 'Montgomery', 'Mount Pleasant', 'Murphy', 'Nacogdoches', 'Nederland', 'New Braunfels', 'North Richland Hills', 'Odessa', 'Orange', 'Palestine', 'Pampa',
        'Paris', 'Parker', 'Pasadena', 'Pearland', 'Pflugerville', 'Pharr', 'Plainview', 'Plano', 'Port Aransas', 'Port Arthur', 'Port Lavaca', 'Portland',
        'Princeton', 'Prosper', 'Red Oak', 'Richardson', 'Richmond', 'Rio Grande City', 'Roanoke', 'Rockport', 'Rockwall', 'Rosenberg', 'Round Rock', 'Rowlett',
        'Royse City', 'Sachse', 'Saginaw', 'San Angelo', 'San Antonio', 'San Benito', 'San Juan', 'San Marcos', 'Schertz', 'Seabrook', 'Seagoville', 'Seguin',
        'Selma', 'Sherman', 'Southlake', 'Spring', 'Stafford', 'Stephenville', 'Sugar Land', 'Sulphur Springs', 'Taylor', 'Temple', 'Terrell', 'Texarkana',
        'Texas City', 'The Colony', 'The Woodlands', 'Tomball', 'Trophy Club', 'Tyler', 'Universal City', 'University Park', 'Uvalde', 'Victoria', 'Waco', 'Watauga',
        'Waxahachie', 'Weatherford', 'Webster', 'Weslaco', 'West University Place', 'White Settlement', 'Wichita Falls', 'Willis', 'Wimberley', 'Wylie',
    ];

    /** The list's spelling of a city, matched without case or extra spaces, or null. */
    public static function match(?string $city): ?string
    {
        $wanted = mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $city) ?? ''));

        foreach (self::ALL as $name) {
            if (mb_strtolower($name) === $wanted) {
                return $name;
            }
        }

        return null;
    }
}
