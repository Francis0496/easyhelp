<?php
declare(strict_types=1);
namespace EasyHelp\Services;
use EasyHelp\Core\Database;

final class ReportService
{
    public const PRIVACY_THRESHOLD=3;

    public function report(array$filters,array$districtScope):array
    {
        $filters['_scope']=$districtScope;
        $district=$this->effectiveDistrict((int)$filters['district_id'],$districtScope);
        $birthWhere=$this->where('b.registration_date','b.district_id','b.status',$filters,$district);
        $deathWhere=$this->where('r.registration_date','r.district_id','r.status',$filters,$district);
        return[
            'totals'=>[
                'births'=>$this->count('birth_records b',$birthWhere),
                'deaths'=>$this->count('death_records r',$deathWhere),
                'certificates'=>$this->certificateCount($filters,$district),
                'verifications'=>$this->verificationCount($filters),
                'late_births'=>$this->lateBirthCount($filters,$district),
            ],
            'births_by_district'=>$this->group('birth_records b JOIN districts d ON d.id=b.district_id','d.name',$birthWhere),
            'births_by_sex'=>$this->group('birth_records b JOIN citizens c ON c.id=b.child_citizen_id','c.sex',$birthWhere),
            'births_by_month'=>$this->group('birth_records b',"DATE_FORMAT(b.registration_date,'%Y-%m')",$birthWhere),
            'births_by_facility'=>$this->group('birth_records b LEFT JOIN health_facilities hf ON hf.id=b.health_facility_id LEFT JOIN institutions i ON i.id=hf.institution_id',"COALESCE(i.name,'Not stated')",$birthWhere),
            'births_by_status'=>$this->group('birth_records b','b.status',$birthWhere),
            'deaths_by_district'=>$this->group('death_records r JOIN districts d ON d.id=r.district_id','d.name',$deathWhere),
            'deaths_by_sex'=>$this->group('death_records r JOIN citizens c ON c.id=r.deceased_citizen_id','c.sex',$deathWhere),
            'deaths_by_month'=>$this->group('death_records r',"DATE_FORMAT(r.registration_date,'%Y-%m')",$deathWhere),
            'deaths_by_cause'=>$this->group('death_records r LEFT JOIN death_causes dc ON dc.id=r.death_cause_id',"COALESCE(dc.category,'Not stated')",$deathWhere),
            'deaths_by_status'=>$this->group('death_records r','r.status',$deathWhere),
            'certificates_by_type'=>$this->certificateGroups($filters,$district),
            'verifications_by_outcome'=>$this->verificationGroups($filters),
        ];
    }

    public function districts(array$scope):array
    {
        $sql='SELECT id,name FROM districts WHERE is_active=1';if($scope!==[])$sql.=' AND id IN('.implode(',',array_map('intval',$scope)).')';$sql.=' ORDER BY name';
        return Database::connection()->query($sql)->fetchAll();
    }

    public function csv(array$report,string$dataset):string
    {
        $allowed=['births_by_district','births_by_sex','births_by_month','births_by_facility','births_by_status','deaths_by_district','deaths_by_sex','deaths_by_month','deaths_by_cause','deaths_by_status','certificates_by_type','verifications_by_outcome'];
        if(!in_array($dataset,$allowed,true))throw new \InvalidArgumentException('Invalid export dataset.');
        $stream=fopen('php://temp','r+');fputcsv($stream,['Category','Count']);
        foreach($report[$dataset]as$row)fputcsv($stream,[$this->safeCsv((string)$row['label']),$this->displayCount((int)$row['total'])]);
        rewind($stream);return(string)stream_get_contents($stream);
    }

    public function displayCount(int$count):string{return$count>0&&$count<self::PRIVACY_THRESHOLD?'<'.self::PRIVACY_THRESHOLD:(string)$count;}
    public static function calculateBarWidth(int$count,int$max):int
    {
        if($count<=0||$max<=0)return 0;
        if($count<self::PRIVACY_THRESHOLD)return 4;
        return max(4,(int)round(100*$count/$max));
    }
    public function safeCsv(string$value):string{return preg_match('/^[=+\-@]/',$value)?"'".$value:$value;}

    private function effectiveDistrict(int$requested,array$scope):?int
    {
        if($requested<1)return null;if($scope!==[]&&!in_array($requested,array_map('intval',$scope),true))throw new \DomainException('District is outside your assigned scope.');return$requested;
    }
    private function where(string$date,string$districtColumn,string$statusColumn,array$f,?int$district):array
    {
        $clauses=[];$params=[];if($f['from']!==''){$clauses[]="{$date}>=:from";$params['from']=$f['from'];}if($f['to']!==''){$clauses[]="{$date}<=:to";$params['to']=$f['to'];}
        if($district){$clauses[]="{$districtColumn}=:district";$params['district']=$district;}elseif(($f['_scope']??[])!==[]){$clauses[]=$districtColumn.' IN('.implode(',',array_map('intval',$f['_scope'])).')';}
        if($f['status']!==''){$clauses[]="{$statusColumn}=:status";$params['status']=$f['status'];}return['sql'=>$clauses?' WHERE '.implode(' AND ',$clauses):'','params'=>$params];
    }
    private function count(string$from,array$where):int{$q=Database::connection()->prepare("SELECT COUNT(*) FROM {$from}{$where['sql']}");$q->execute($where['params']);return(int)$q->fetchColumn();}
    private function group(string$from,string$expression,array$where):array{$q=Database::connection()->prepare("SELECT {$expression} label,COUNT(*) total FROM {$from}{$where['sql']} GROUP BY {$expression} ORDER BY total DESC,label");$q->execute($where['params']);return$q->fetchAll();}
    private function certificateCount(array$f,?int$d):int{$w=$this->certificateWhere($f,$d);return$this->count('certificates c LEFT JOIN birth_records b ON b.id=c.birth_record_id LEFT JOIN death_records r ON r.id=c.death_record_id',$w);}
    private function certificateGroups(array$f,?int$d):array{$w=$this->certificateWhere($f,$d);return$this->group('certificates c LEFT JOIN birth_records b ON b.id=c.birth_record_id LEFT JOIN death_records r ON r.id=c.death_record_id','c.certificate_type',$w);}
    private function certificateWhere(array$f,?int$d):array{$clauses=[];$p=[];if($f['from']!==''){$clauses[]='c.issue_date>=:from';$p['from']=$f['from'];}if($f['to']!==''){$clauses[]='c.issue_date<=:to';$p['to']=$f['to'];}if($d){$clauses[]='COALESCE(b.district_id,r.district_id)=:district';$p['district']=$d;}elseif(($f['_scope']??[])!==[])$clauses[]='COALESCE(b.district_id,r.district_id) IN('.implode(',',array_map('intval',$f['_scope'])).')';return['sql'=>$clauses?' WHERE '.implode(' AND ',$clauses):'','params'=>$p];}
    private function verificationCount(array$f):int{$w=$this->verificationWhere($f);return$this->count('certificate_verifications v',$w);}
    private function verificationGroups(array$f):array{$w=$this->verificationWhere($f);return$this->group('certificate_verifications v','v.outcome',$w);}
    private function verificationWhere(array$f):array{$c=[];$p=[];if($f['from']!==''){$c[]='DATE(v.verified_at)>=:from';$p['from']=$f['from'];}if($f['to']!==''){$c[]='DATE(v.verified_at)<=:to';$p['to']=$f['to'];}return['sql'=>$c?' WHERE '.implode(' AND ',$c):'','params'=>$p];}
    private function lateBirthCount(array$f,?int$d):int{$w=$this->where('b.registration_date','b.district_id','b.status',$f,$d);$w['sql'].=($w['sql']?' AND ':' WHERE ').'DATEDIFF(b.registration_date,b.birth_date)>42';return$this->count('birth_records b',$w);}
}
