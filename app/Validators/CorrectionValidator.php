<?php
declare(strict_types=1);
namespace EasyHelp\Validators;

final class CorrectionValidator
{
    public static function request(array$data):array
    {
        $errors=[];$type=strtolower(trim((string)($data['record_type']??'')));$field=trim((string)($data['field_name']??''));$value=trim((string)($data['new_value']??''));$reason=trim((string)($data['reason']??''));
        $allowed=['birth'=>['birth_date','birth_time','place_of_birth','birth_type'],'death'=>['death_date','death_time','place_of_death','residence','cause_details']];
        if(!isset($allowed[$type])||!in_array($field,$allowed[$type]??[],true))$errors[]='Select a permitted correction field.';
        if((int)($data['record_id']??0)<1)$errors[]='Select a valid registration.';
        if($value===''||mb_strlen($value)>500)$errors[]='A new value of no more than 500 characters is required.';
        if(mb_strlen($reason)<10||mb_strlen($reason)>1000)$errors[]='Reason must be between 10 and 1000 characters.';
        if(in_array($field,['birth_date','death_date'],true)&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))$errors[]='Use YYYY-MM-DD for the corrected date.';
        if(in_array($field,['birth_time','death_time'],true)&&!preg_match('/^\d{2}:\d{2}(?::\d{2})?$/',$value))$errors[]='Use HH:MM for the corrected time.';
        if($field==='birth_type'&&!in_array($value,['SINGLE','TWIN','TRIPLET','OTHER_MULTIPLE','NOT_STATED'],true))$errors[]='Invalid birth type.';
        return array_values(array_unique($errors));
    }
    public static function decision(array$data):array
    {
        $action=strtolower(trim((string)($data['action']??'')));$notes=trim((string)($data['review_notes']??''));$errors=[];
        if(!in_array($action,['approve','reject'],true))$errors[]='Select approve or reject.';
        if(mb_strlen($notes)<5||mb_strlen($notes)>1000)$errors[]='Review notes must be between 5 and 1000 characters.';
        return$errors;
    }
}
