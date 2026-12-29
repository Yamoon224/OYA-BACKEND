<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

/** What a resource offers. A closed list, so that every app can label and illustrate each one. */
enum Amenity: string
{
    case Wifi = 'wifi';
    case AirConditioning = 'air_conditioning';
    case Parking = 'parking';
    case Tv = 'tv';
    case Projector = 'projector';
    case Screen = 'screen';
    case Whiteboard = 'whiteboard';
    case Desk = 'desk';
    case Coffee = 'coffee';
    case Kitchen = 'kitchen';
    case WashingMachine = 'washing_machine';
    case Pool = 'pool';
    case SoundSystem = 'sound_system';
    case Lighting = 'lighting';
    case Security = 'security';
    case Accessible = 'accessible';
}
