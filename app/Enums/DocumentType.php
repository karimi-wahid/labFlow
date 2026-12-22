<?php

namespace App\Enums;

enum DocumentType: string
{
    case Patient = 'PAT';
    case Order = 'ORD';
    case Invoice = 'INV';
    case Sample = 'SMP';
}
