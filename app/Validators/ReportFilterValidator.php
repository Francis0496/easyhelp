<?php
declare(strict_types=1);
namespace EasyHelp\Validators;

final class ReportFilterValidator
{
    public static function normalize(array$data):array
    {
        $from=trim((string)($data['from']??''));$to=trim((string)($data['to']??''));$district=(int)($data['district_id']??0);$status=strtoupper(trim((string)($data['status']??'')));
        foreach(['from'=>$from,'to'=>$to]as$name=>$value)if($value!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))throw new \InvalidArgumentException("Invalid {$name} date.");
        if($from!==''&&$to!==''&&$from>$to)throw new \InvalidArgumentException('From date cannot be after to date.');
        $statuses=['','DRAFT','SUBMITTED','UNDER_REVIEW','APPROVED','REJECTED','CORRECTION_REQUESTED','CERTIFICATE_ISSUED','ARCHIVED'];
        if(!in_array($status,$statuses,true))throw new \InvalidArgumentException('Invalid registration status.');
        return['from'=>$from,'to'=>$to,'district_id'=>$district,'status'=>$status];
    }
}
