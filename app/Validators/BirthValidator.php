<?php
declare(strict_types=1);
namespace EasyHelp\Validators;

final class BirthValidator
{
    public static function notification(array $data): array
    {
        $errors=[];
        $birthDate=(string)($data['birth_date']??'');
        if (!in_array($data['child_sex']??'', ['MALE','FEMALE','INTERSEX','NOT_STATED'], true)) $errors[]='Select a valid sex.';
        if (!$birthDate || !\DateTimeImmutable::createFromFormat('Y-m-d',$birthDate)) $errors[]='Enter a valid date of birth.';
        elseif ($birthDate>date('Y-m-d')) $errors[]='Date of birth cannot be in the future.';
        if (mb_strlen(trim((string)($data['place_of_birth']??'')))<2) $errors[]='Place of birth is required.';
        if ((int)($data['district_id']??0)<1) $errors[]='District is required.';
        foreach(['informant_first_name'=>'Informant first name','informant_last_name'=>'Informant last name','informant_relationship'=>'Informant relationship'] as $key=>$label) {
            if (mb_strlen(trim((string)($data[$key]??'')))<2) $errors[]=$label.' is required.';
        }
        if (($data['informant_email']??'')!=='' && !filter_var($data['informant_email'],FILTER_VALIDATE_EMAIL)) $errors[]='Informant email is invalid.';
        foreach(['child_first_name','child_last_name','mother_first_name','mother_last_name','father_first_name','father_last_name'] as $key) {
            if (isset($data[$key]) && mb_strlen((string)$data[$key])>100) $errors[]='A name is too long.';
        }
        return array_values(array_unique($errors));
    }

    public static function decision(string $action,string $reason): array
    {
        if (!in_array($action,['approve','reject','correction'],true)) return ['Invalid review action.'];
        if (in_array($action,['reject','correction'],true) && mb_strlen(trim($reason))<5) return ['A reason of at least five characters is required.'];
        return [];
    }
}

