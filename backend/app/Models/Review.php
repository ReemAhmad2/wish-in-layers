<?php

namespace App\Models;

use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasImage;

    /** بتبين لما الزبون ما إله صورة. */
    public const DEFAULT_IMAGE = 'img/avatar.svg';

    protected $fillable = ['name', 'text', 'image'];
}
