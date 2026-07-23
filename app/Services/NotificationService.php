<?php
declare(strict_types=1);
namespace EasyHelp\Services;
use EasyHelp\Core\Database;

final class NotificationService
{
    public function send(int$user,string$type,string$title,string$message,?string$url=null):void
    {
        Database::connection()->prepare('INSERT INTO notifications(user_id,notification_type,title,message,action_url)VALUES(:user,:type,:title,:message,:url)')
            ->execute(['user'=>$user,'type'=>$type,'title'=>$title,'message'=>$message,'url'=>$url]);
    }
    public function sendToPermission(string$permission,string$type,string$title,string$message,string$url):void
    {
        Database::connection()->prepare('INSERT INTO notifications(user_id,notification_type,title,message,action_url)
            SELECT DISTINCT u.id,:type,:title,:message,:url FROM users u JOIN user_roles ur ON ur.user_id=u.id
            JOIN role_permissions rp ON rp.role_id=ur.role_id JOIN permissions p ON p.id=rp.permission_id
            WHERE p.name=:permission AND u.status="ACTIVE" AND u.deleted_at IS NULL')
            ->execute(['type'=>$type,'title'=>$title,'message'=>$message,'url'=>$url,'permission'=>$permission]);
    }
    public function inbox(int$user):array
    {
        $q=Database::connection()->prepare('SELECT * FROM notifications WHERE user_id=:user ORDER BY created_at DESC LIMIT 100');$q->execute(['user'=>$user]);return$q->fetchAll();
    }
    public function unread(int$user):int{$q=Database::connection()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=:user AND read_at IS NULL');$q->execute(['user'=>$user]);return(int)$q->fetchColumn();}
    public function markRead(int$id,int$user):void
    {
        $q=Database::connection()->prepare('UPDATE notifications SET read_at=COALESCE(read_at,NOW()) WHERE id=:id AND user_id=:user');$q->execute(['id'=>$id,'user'=>$user]);if($q->rowCount()!==1)throw new \DomainException('Notification not found.');
    }
    public function markAllRead(int$user):void{Database::connection()->prepare('UPDATE notifications SET read_at=COALESCE(read_at,NOW()) WHERE user_id=:user')->execute(['user'=>$user]);}
}
