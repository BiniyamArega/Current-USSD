<?php

namespace Robin001\LaravelAmole\Controllers;

use Illuminate\Support\Str;
use Robin001\LaravelAmole\AmoleService;

class AmoleController
{

    public function __invoke(AmoleService $amoleService,$customerId){
        return $amoleService->customerGet($$customerId);

    }

    public function customer(AmoleService $amoleService,$customerId){
        return $amoleService->customerGet($$customerId);
    }
}
