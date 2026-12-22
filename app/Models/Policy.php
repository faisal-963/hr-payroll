<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A rule of the company, written by HR and read by everybody. */
#[Fillable(['title', 'body'])]
class Policy extends Model {}
