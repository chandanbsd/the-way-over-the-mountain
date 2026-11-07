<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Blocked = 'blocked';
    case Deleted = 'deleted';
}
