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
        foreach(['requester_name'=>'Requester name','relationship_to_subject'=>'Relationship','purpose'=>'Purpose']as$key=>$label)
            if(mb_strlen(trim((string)($data[$key]??'')))<2)$errors[]=$label.' is required.';
        if(($data['requester_email']??'')!==''&&!filter_var($data['requester_email'],FILTER_VALIDATE_EMAIL))$errors[]='Enter a valid email.';
        return$errors;
    }
}
