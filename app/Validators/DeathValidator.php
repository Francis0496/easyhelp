<?php
declare(strict_types=1);
namespace EasyHelp\Validators;

final class DeathValidator
{
    public static function notification(array $data): array
    {
        $errors=[];
        foreach(['deceased_first_name'=>'Deceased first name','deceased_last_name'=>'Deceased last name',
            'place_of_death'=>'Place of death','informant_first_name'=>'Informant first name',
            'informant_last_name'=>'Informant last name','informant_relationship'=>'Informant relationship'] as $key=>$label) {
            if(mb_strlen(trim((string)($data[$key]??'')))<2)$errors[]=$label.' is required.';
        }
        if(!in_array($data['sex']??'',['MALE','FEMALE','INTERSEX','NOT_STATED'],true))$errors[]='Select a valid sex.';
        $death=(string)($data['death_date']??'');$birth=(string)($data['date_of_birth']??'');
        if(!$death||!\DateTimeImmutable::createFromFormat('Y-m-d',$death))$errors[]='Enter a valid date of death.';
        elseif($death>date('Y-m-d'))$errors[]='Date of death cannot be in the future.';
        if($birth!==''&&(!\DateTimeImmutable::createFromFormat('Y-m-d',$birth)||$birth>$death))$errors[]='Date of birth must be valid and not later than death.';
        if((int)($data['district_id']??0)<1)$errors[]='District is required.';
        if(($data['informant_email']??'')!==''&&!filter_var($data['informant_email'],FILTER_VALIDATE_EMAIL))$errors[]='Informant email is invalid.';
        if(($data['medically_certified']??'0')==='1'&&(int)($data['death_cause_id']??0)<1)$errors[]='A cause category is required for a medically certified death.';
        return array_values(array_unique($errors));
    }

    public static function decision(string $action,string $reason): array
    {
        if(!in_array($action,['approve','reject','correction'],true))return['Invalid review action.'];
        if(in_array($action,['reject','correction'],true)&&mb_strlen(trim($reason))<5)return['A reason of at least five characters is required.'];
        return[];
    }
}

