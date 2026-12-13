<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $outstanding = bcsub((string) ($this->credit_orders_sum_total_amount ?? 0), (string) ($this->credit_payments_sum_amount ?? 0), 2);
        $outstanding = bccomp($outstanding, '0', 2) > 0 ? $outstanding : '0.00';
        $available = bcsub($this->credit_limit, $outstanding, 2);
        $available = bccomp($available, '0', 2) > 0 ? $available : '0.00';

        if ($request->routeIs('pos.customers')) {
            return [
                'id' => $this->id,
                'name' => $this->display_name,
                'creditLimit' => $this->credit_limit,
                'availableCredit' => $available,
            ];
        }

        return [
            'id' => $this->id,
            'employeeNumber' => $this->employee_number,
            'firstName' => $this->first_name,
            'middleName' => $this->middle_name,
            'lastName' => $this->last_name,
            'name' => $this->display_name,
            'sex' => $this->sex,
            'birthDate' => $this->birth_date?->toDateString(),
            'address' => $this->address,
            'creditLimit' => $this->credit_limit,
            'refundDebtReduction' => bcadd((string) ($this->credit_refund_reductions ?? 0), '0', 2),
            'outstandingBalance' => $outstanding,
            'availableCredit' => in_array($request->user()?->role, [UserRole::Accounting, UserRole::Manager], true) ? null : $available,
            'isActive' => $this->is_active,
        ];
    }
}
