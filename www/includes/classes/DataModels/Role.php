<?php

namespace NASA\ISLE\DataModels;

enum Role: int
{
    case DOES_NOT_EXIST = 0;
    case DISABLED = 1;
    case VIEWER = 2;
    case USER = 4;
    case CONTRIBUTOR = 8;
    case ADMINISTRATOR = 16;

    public function displayName()
    {
        return ucwords(strtolower($this->name));
    }
}
