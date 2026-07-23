<?php
declare(strict_types=1);
namespace EasyHelp\Validators;

final class CitizenValidator
{
    public static function citizen(array$data):array
    {
        $errors=[];foreach(['first_name'=>'First name','last_name'=>'Last name']as$key=>$label)if(mb_strlen(trim((string)($data[$key]??'')))<2)$errors[]=$label.' is required.';
        if(!in_array($data['sex']??'',['MALE','FEMALE','INTERSEX','NOT_STATED'],true))$errors[]='Select a valid sex.';
        $dob=(string)($data['date_of_birth']??'');if($dob!==''&&(!\DateTimeImmutable::createFromFormat('Y-m-d',$dob)||$dob>date('Y-m-d')))$errors[]='Enter a valid date of birth.';
        if((int)($data['district_id']??0)<1)$errors[]='District is required.';
        return$errors;
    }
    public static function relationship(array$data):array
    {
        $errors=[];if((int)($data['related_citizen_id']??0)<1)$errors[]='Select a related citizen.';
        if(!in_array($data['relationship_type']??'',['PARENT','CHILD','SPOUSE','GUARDIAN','DEPENDANT','OTHER'],true))$errors[]='Select a valid relationship.';
        if(($data['valid_from']??'')&&($data['valid_to']??'')&&$data['valid_to']<$data['valid_from'])$errors[]='Relationship end date cannot precede its start date.';
        return$errors;
    }
}

