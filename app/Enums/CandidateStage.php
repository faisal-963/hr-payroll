<?php

namespace App\Enums;

/** In the order a candidate moves through them. Hired is only reached by creating the employee. */
enum CandidateStage: string
{
    case Applied = 'applied';
    case Interview = 'interview';
    case Offer = 'offer';
    case Hired = 'hired';
    case Rejected = 'rejected';
}
