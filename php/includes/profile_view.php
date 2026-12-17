<?php
require_once __DIR__.'/reward_art.php';
require_once __DIR__.'/characters.php';
require_once __DIR__.'/user_badge.php';
require_once __DIR__.'/journey.php';
require_once __DIR__.'/ranks.php';
function profile_read(mysqli $conn,int $id): ?array {
 $q=$conn->prepare('SELECT player_id,username,level,xp,points,sabiduria,avatar,title,is_admin,is_test,created_at FROM users WHERE id=?');$q->bind_param('i',$id);$q->execute();$user=$q->get_result()->fetch_assoc();$q->close();if(!$user)return null;
 foreach(['level','xp','points','sabiduria'] as $key)$user[$key]=(int)$user[$key];
 if(!in_array($user['avatar'],character_ids(),true))$user['avatar']='peregrino';
 $q=$conn->prepare('SELECT COUNT(*)+1 position FROM users WHERE is_test=0 AND (points>? OR (points=? AND id<?))');$q->bind_param('iii',$user['points'],$user['points'],$id);$q->execute();$user['position']=(int)$q->get_result()->fetch_assoc()['position'];$q->close();
 $user['experience']=gp_pass($user['xp'],gp_config($conn));$rank=realm_rank($user['points']);$user['rank']=$rank['name'];$user['rank_asset']=$rank['asset'];$user['next_rank']=$rank['next']?[$rank['next']['name'],$rank['next']['min']]:null;$user['rank_start']=$rank['min'];
 $q=$conn->prepare("SELECT g.id,g.name,g.shield_id,gm.role FROM group_members gm JOIN groups g ON g.id=gm.group_id WHERE gm.user_id=? AND g.is_active=1 LIMIT 1");$q->bind_param('i',$id);$q->execute();$user['clan']=$q->get_result()->fetch_assoc();$q->close();
 $q=$conn->prepare("SELECT COUNT(*) total FROM friends WHERE (requester_id=? OR receiver_id=?) AND status='aceptada'");$q->bind_param('ii',$id,$id);$q->execute();$user['friends']=(int)$q->get_result()->fetch_assoc()['total'];$q->close();
 $q=$conn->prepare("SELECT COUNT(*) total FROM friends WHERE receiver_id=? AND status='pendiente'");$q->bind_param('i',$id);$q->execute();$user['requests']=(int)$q->get_result()->fetch_assoc()['total'];$q->close();
 $q=$conn->prepare("SELECT rd.id,rd.category_id,rd.rewards_json,urp.definition_snapshot,rd.asset_path,rd.name,rd.description,rd.reward_type,rd.reward_value,rd.type,i.created_at AS claimed_at FROM achievement_inventory i JOIN reward_definitions rd ON rd.id=i.reward_id LEFT JOIN user_reward_progress urp ON urp.reward_id=i.reward_id AND urp.user_id=i.user_id WHERE i.user_id=? AND i.kind='trophy' AND i.item_key=CONCAT('reward-',i.reward_id) AND rd.catalog='official-v2' ORDER BY i.created_at DESC,rd.id DESC");$q->bind_param('i',$id);$q->execute();$user['rewards']=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();
 $q=$conn->prepare('SELECT trophies FROM achievement_showcase WHERE user_id=?');$q->execute([$id]);$show=$q->get_result()->fetch_assoc();$ids=json_decode($show['trophies']??'[]',true);$user['featured']=$show?array_values(array_filter(array_map(function($id)use($user){foreach($user['rewards'] as $r)if((int)$r['id']===$id)return $r;return null;},$ids))):array_slice($user['rewards'],0,3);
 $user['book']='Génesis';foreach(journey_catalog()['books'] as $book)if($user['level']>=$book['start'])$user['book']=$book['name'];
 return $user;
}
function profile_reward_art(array $reward): string {
 if(isset($reward['category_id']))return htmlspecialchars(reward_display_art($reward,json_decode($reward['definition_snapshot']??$reward['rewards_json'],true)??[]),ENT_QUOTES,'UTF-8');
 if(!empty($reward['asset_path']))return htmlspecialchars($reward['asset_path'],ENT_QUOTES,'UTF-8');
 if($reward['reward_type']==='avatar'&&in_array($reward['reward_value'],character_ids(),true))return 'imgs/mobile/characters/'.$reward['reward_value'].'-portrait-v1.webp';
 return match($reward['reward_type']){'title'=>'imgs/mobile/profile/rank-path-v1.webp','xp'=>'imgs/xp-ui.webp','sabiduria'=>'imgs/sabiduria-ui.webp','points'=>'imgs/puntos-ui.webp',default=>'imgs/mobile/icons/ranking-v1.webp'};
}
function profile_escape($value): string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
