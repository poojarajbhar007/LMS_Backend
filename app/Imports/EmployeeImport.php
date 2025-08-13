<?php

namespace App\Imports;

class EmployeeImport
{
    /**
     * Get the expected column headers
     */
    public static function getExpectedHeaders(): array
    {
        return [
            'name',
            'email',
            'type',
            'designation',
            'department',
            'status',
            'joining_date',
            'phone_number',
            'dob',
            'gender',
            'bloodgroup',
            'address',
            'work_location',
            'assigning_manager'
        ];
    }
}