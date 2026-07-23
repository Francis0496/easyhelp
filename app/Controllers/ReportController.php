<?php
declare(strict_types=1);
namespace EasyHelp\Controllers;
use EasyHelp\Core\{Request,Response,View};
use EasyHelp\Services\{AuthService,ReportService};
use EasyHelp\Validators\ReportFilterValidator;

final class ReportController
{
    public function index(Request$request):string
    {
        try{$filters=ReportFilterValidator::normalize($_GET);}catch(\InvalidArgumentException$e){$filters=ReportFilterValidator::normalize([]);$error=$e->getMessage();}
        $user=AuthService::user();$service=new ReportService();$filters['_scope']=$user['scopes']['districts'];
        return View::render('reports/index',['title'=>'Reports and analytics','filters'=>$filters,'report'=>$service->report($filters,$user['scopes']['districts']),
            'districts'=>$service->districts($user['scopes']['districts']),'error'=>$error??null,'threshold'=>ReportService::PRIVACY_THRESHOLD],'layouts/app');
    }
    public function export(Request$request):void
    {
        try{$filters=ReportFilterValidator::normalize($_GET);$user=AuthService::user();$filters['_scope']=$user['scopes']['districts'];$service=new ReportService();
            $csv=$service->csv($service->report($filters,$user['scopes']['districts']),(string)$request->input('dataset',''));
            http_response_code(200);header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="easyhelp-report.csv"');header('Cache-Control: no-store');echo "\xEF\xBB\xBF".$csv;
        }catch(\InvalidArgumentException|\DomainException$e){Response::json(['error'=>['code'=>'INVALID_REPORT','message'=>$e->getMessage()]],422);}
    }
}
