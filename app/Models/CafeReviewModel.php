<?php

namespace App\Models;

use CodeIgniter\Model;

class CafeReviewModel extends Model
{
    protected $table = 'cafe_reviews';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'cafe_id',
        'reviewer_alias',
        'rating',
        'comment',
        'observed_at',
        'source',
        'is_visible',
    ];
}
