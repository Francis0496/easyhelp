<?php
declare(strict_types=1);
namespace EasyHelp\Validators;
final class CertificateValidator
{
    public static function issue(array $data):array
    {
        $errors=[];
        if(!in_array($data['certificate_type']??'',['BIRTH','DEATH'],true))$errors[]='Select a certificate type.';
        if((int)($data['record_id']??0)<1)$errors[]='An approved registration is required.';
        return$errors;
    }
    public static function request(array $data):array
    {
        $errors=[];
        if(!in_array($data['certificate_type']??'',['BIRTH','DEATH'],true))$errors[]='Select a certificate type.';
        foreach(['requester_name'=>200,'subject_name'=>200,'relationship_to_subject'=>100,'purpose'=>500,'requester_email'=>254,'requester_phone'=>30,'registration_reference'=>40] as $key=>$max) {
            if(isset($data[$key])&&!is_string($data[$key])) { $errors[]='Invalid request field.'; continue; }
            $value=trim($data[$key]??'');
            if(in_array($key,['requester_name','subject_name','relationship_to_subject','purpose'],true)&&mb_strlen($value)<2)$errors[]=ucfirst(str_replace('_',' ',$key)).' is required.';
            if(mb_strlen($value)>$max)$errors[]=ucfirst(str_replace('_',' ',$key)).' is too long.';
        }
        if($errors)return $errors;
        if(($data['requester_email']??'')!==''&&!filter_var($data['requester_email'],FILTER_VALIDATE_EMAIL))$errors[]='Enter a valid email.';
        return$errors;
    }
}
