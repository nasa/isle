<?php

namespace NASA\ISLE\DataModels;

enum TransactionType: int
{
    case NONE = 0;
    case CHECK_OUT = 1;
    case CHECK_IN = 2;
    case RESTRICT = 3;
    case UNRESTRICT = 4;

    public function displayName()
    {
        return ucwords(strtolower(str_replace('_', '-', $this->name)));
    }

    public function isAvailable()
    {
        return ($this != $this::class::CHECK_OUT) && ($this != $this::class::UNRESTRICT);
    }
}
