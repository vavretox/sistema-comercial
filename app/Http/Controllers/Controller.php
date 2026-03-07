<?php

namespace App\Http\Controllers;

use App\Support\ResolvesActorId;

abstract class Controller
{
    use ResolvesActorId;
}
