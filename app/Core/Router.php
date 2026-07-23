<?php
declare(strict_types=1);
namespace EasyHelp\Core;
final class Router
{
 private array $routes=[];
 public function get(string $path,callable $handler):void{$this->add('GET',$path,$handler);}
 public function add(string $method,string $path,callable $handler):void{$this->routes[strtoupper($method)][$this->normalizePath($path)]=$handler;}
 public function dispatch(Request $request):void
 {
  $methodRoutes=$this->routes[$request->method()]??[];$handler=$methodRoutes[$request->path()]??null;$parameters=[];
  if($handler===null){foreach($methodRoutes as $pattern=>$candidate){if(!str_contains($pattern,'{'))continue;$regex=preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/','(?P<$1>[1-9][0-9]*)',$pattern);if(preg_match('#^'.$regex.'$#',$request->path(),$matches)){foreach($matches as $key=>$value)if(is_string($key))$parameters[]=(int)$value;$handler=$candidate;break;}}}
  if($handler===null){Response::html(View::render('errors/404',['title'=>'Page not found'],'layouts/guest'),404);return;}
  $result=$handler($request,...$parameters);if(is_string($result))Response::html($result);
 }
 private function normalizePath(string $path):string{$normalized='/'.trim($path,'/');return $normalized==='/'?'/':rtrim($normalized,'/');}
}