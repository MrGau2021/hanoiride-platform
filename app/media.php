<?php
function media_usage(int $id): array {
    $m=sql('SELECT public_url FROM x24_media WHERE id=?',[$id])->fetch();if(!$m)return [];$needle=str_starts_with($m['public_url'],'/media/')?'/media/'.$id.'/':$m['public_url'];$references=[];
    foreach(['settings'=>['value'],'pages'=>['image_path'],'posts'=>['image_path','body'],'vehicles'=>['image_path'],'service_types'=>['image_path'],'banners'=>['image_path'],'routes'=>['image_path'],'seo_settings'=>['image_path']] as $table=>$columns){foreach($columns as $column){$key=$table==='settings'?'name':($table==='seo_settings'?'path':'id');$stmt=sql('SELECT '.$key.' AS reference FROM x24_'.$table.' WHERE '.$column.' LIKE ?',['%'.$needle.'%']);foreach($stmt->fetchAll() as $r)$references[]=$table.' #'.$r['reference'];}}
    foreach(['x24_drivers'=>'avatar_media_id','x24_vehicles'=>'primary_image_id','x24_vehicle_images'=>'media_id'] as $table=>$field)foreach(sql('SELECT id FROM '.$table.' WHERE '.$field.'=?',[$id])->fetchAll(PDO::FETCH_COLUMN) as $ref)$references[]=$table.' #'.$ref;
    return array_values(array_unique($references));
}
function media_upload(array $file,?int $folder=null,?int $replace=null,?string $visibility=null): array {
    $user=require_admin('media.manage');
    if($visibility!==null&&!in_array($visibility,['public','private'],true))throw new InvalidArgumentException('Quyền truy cập ảnh chưa hợp lệ.');
    if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||($file['size']??0)>5*1024*1024||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('Chọn ảnh JPEG/PNG/WebP tối đa 5 MB.');
    $original=mb_substr(basename(str_replace('\\','/',(string)$file['name'])),0,190);
    if(preg_match('/\.(php[0-9]*|phtml|phar|html?|js|cgi|sh|exe|htaccess)(\.|$)/i',$original))throw new InvalidArgumentException('Tên file có phần mở rộng bị cấm.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$extension=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;$inputExt=strtolower(pathinfo($original,PATHINFO_EXTENSION));
    if(!$extension||!in_array($inputExt,$extension==='jpg'?['jpg','jpeg']:[$extension],true))throw new InvalidArgumentException('Nội dung ảnh và phần mở rộng không khớp hoặc định dạng không được phép.');
    $size=@getimagesize($file['tmp_name']);if(!$size||$size[0]<1||$size[1]<1||$size[0]*$size[1]>24000000||$size['mime']!==$mime)throw new InvalidArgumentException('Ảnh không hợp lệ hoặc vượt giới hạn 24 megapixel.');
    if($folder&&!sql('SELECT 1 FROM x24_media_folders WHERE id=?',[$folder])->fetchColumn())throw new InvalidArgumentException('Thư mục ảnh không tồn tại.');
    $base=date('Y/m').'/'.bin2hex(random_bytes(16));$directory=STORAGE.'/media/'.dirname($base);if(!is_dir($directory)&&!mkdir($directory,0700,true))throw new RuntimeException('Cannot create media directory');
    $originalPath=$base.'.'.$extension;$destination=STORAGE.'/media/'.$originalPath;
    if(!move_uploaded_file($file['tmp_name'],$destination))throw new RuntimeException('Cannot store upload');@chmod($destination,0600);
    $variants=[];$width=(int)$size[0];$height=(int)$size[1];$files=[$destination];
    try {
      $memory=ini_get('memory_limit');$limit=-1;if(preg_match('/^(\d+)([KMG]?)$/i',$memory,$match))$limit=(int)$match[1]*(1024**([''=>0,'K'=>1,'M'=>2,'G'=>3][strtoupper($match[2])]));
      $canTransform=extension_loaded('gd')&&function_exists('imagewebp')&&($limit<0||$width*$height*9+memory_get_usage(true)<$limit*.7);
      if($canTransform){$image=@imagecreatefromstring((string)file_get_contents($destination));if(!$image)throw new InvalidArgumentException('Không thể giải mã ảnh.');
        if($mime==='image/jpeg'&&function_exists('exif_read_data')){$exif=@exif_read_data($destination);$orientation=(int)($exif['Orientation']??1);if(in_array($orientation,[2,4,5,7],true))imageflip($image,in_array($orientation,[2,5],true)?IMG_FLIP_HORIZONTAL:IMG_FLIP_VERTICAL);if(in_array($orientation,[3,5,6,7,8],true)){$angle=[3=>180,5=>90,6=>-90,7=>-90,8=>90][$orientation];$rotated=imagerotate($image,$angle,0);if($rotated){imagedestroy($image);$image=$rotated;}}}
        $width=imagesx($image);$height=imagesy($image);
        foreach(['thumb'=>320,'medium'=>960,'large'=>1920,'original'=>2400] as $name=>$max){$w=min($max,$width);$h=max(1,(int)round($height*$w/$width));$target=imagecreatetruecolor($w,$h);imagealphablending($target,false);imagesavealpha($target,true);$transparent=imagecolorallocatealpha($target,0,0,0,127);imagefill($target,0,0,$transparent);imagecopyresampled($target,$image,0,0,0,0,$w,$h,$width,$height);$variant=$base.'-'.$name.'.webp';if(!imagewebp($target,STORAGE.'/media/'.$variant,83))throw new RuntimeException('Cannot encode image');$files[]=STORAGE.'/media/'.$variant;@chmod(STORAGE.'/media/'.$variant,0600);$variants[$name]=['path'=>$variant,'mime'=>'image/webp','width'=>$w,'height'=>$h];imagedestroy($target);}
        imagedestroy($image);unlink($destination);$originalPath=$variants['original']['path'];$destination=STORAGE.'/media/'.$originalPath;$mime='image/webp';$extension='webp';$width=$variants['original']['width'];$height=$variants['original']['height'];
      }
      db()->beginTransaction();
      if($replace){sql('SELECT id FROM x24_dispatch_mutex WHERE id=1 FOR UPDATE')->fetchColumn();$affected=sql("SELECT DISTINCT b.id FROM x24_bookings b LEFT JOIN x24_drivers d ON d.id=b.driver_id LEFT JOIN x24_vehicles v ON v.id=b.vehicle_id LEFT JOIN x24_vehicle_images vi ON vi.vehicle_id=v.id WHERE b.status NOT IN('completed','cancelled','no_show') AND (d.avatar_media_id=? OR v.primary_image_id=? OR vi.media_id=?)",[$replace,$replace,$replace])->fetchAll(PDO::FETCH_COLUMN);foreach($affected as $bookingId)d5_lock_booking((int)$bookingId);}
      if($replace){$old=sql('SELECT * FROM x24_media WHERE id=? AND deleted_at IS NULL',[$replace])->fetch();if(!$old||$old['is_bundled'])throw new InvalidArgumentException('Chỉ thay thế ảnh đã upload. Ảnh bộ nhận diện dùng chọn ảnh mới để thay.');$id=$replace;sql('UPDATE x24_media SET original_name=?,stored_filename=?,mime_type=?,extension=?,file_size=?,width=?,height=?,storage_path=?,variants=?,sha256=?,uploaded_by=?,updated_at=CURRENT_TIMESTAMP WHERE id=?',[$original,basename($originalPath),$mime,$extension,filesize($destination),$width,$height,$originalPath,json_encode($variants),hash_file('sha256',$destination),$user['id'],$id]);}
      else{sql('INSERT INTO x24_media(folder_id,original_name,display_name,stored_filename,mime_type,extension,file_size,width,height,storage_path,public_url,variants,sha256,uploaded_by,visibility) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$folder,$original,pathinfo($original,PATHINFO_FILENAME),basename($originalPath),$mime,$extension,filesize($destination),$width,$height,$originalPath,'pending-'.bin2hex(random_bytes(16)),json_encode($variants),hash_file('sha256',$destination),$user['id'],$visibility??'public']);$id=(int)db()->lastInsertId();sql('UPDATE x24_media SET public_url=? WHERE id=?',['/media/'.$id.'/original',$id]);}
      if($replace){sql('UPDATE x24_drivers SET avatar_consent=0 WHERE avatar_media_id=?',[$id]);sql('UPDATE x24_vehicles SET photo_verified=0 WHERE primary_image_id=?',[$id]);}
      audit($replace?'media_replace':'media_upload',$id);db()->commit();
      if(isset($old))media_unlink_files($old);
      return ['id'=>$id,'url'=>'/media/'.$id.'/original','thumb'=>'/media/'.$id.'/thumb','width'=>$width,'height'=>$height];
    }catch(Throwable $ex){if(db()->inTransaction())db()->rollBack();foreach($files as $file)if(is_file($file))@unlink($file);throw $ex;}finally{d5_release_booking_locks();}
}
function media_unlink_files(array $media): void {
    if($media['is_bundled'])return;$paths=[$media['storage_path']];foreach(json_decode($media['variants'],true)?:[] as $v)$paths[]=$v['path'];
    foreach(array_unique($paths) as $relative){if(!preg_match('~^[0-9]{4}/[0-9]{2}/[a-f0-9]{32}(?:-(?:original|thumb|medium|large))?\.(?:jpg|png|webp)$~',$relative))continue;$file=STORAGE.'/media/'.$relative;if(is_file($file))unlink($file);}
}
function media_delete(int $id): void {
    require_admin('media.manage');$item=sql('SELECT * FROM x24_media WHERE id=? AND deleted_at IS NULL',[$id])->fetch();if(!$item)throw new InvalidArgumentException('Không tìm thấy ảnh.');if($item['is_bundled'])throw new InvalidArgumentException('Không xóa tài nguyên gốc của bộ giao diện; hãy thay ảnh tại cấu hình nội dung.');$usage=media_usage($id);if($usage)throw new InvalidArgumentException('Ảnh đang được dùng: '.implode(', ',$usage));
    sql('UPDATE x24_media SET deleted_at=CURRENT_TIMESTAMP WHERE id=?',[$id]);media_unlink_files($item);audit('media_delete',$id);
}
function serve_media(int $id,string $variant,bool $privateAuthorized=false): never {
    $m=sql('SELECT * FROM x24_media WHERE id=? AND deleted_at IS NULL',[$id])->fetch();if(!$m){http_response_code(404);exit;}
    $private=$privateAuthorized||($m['visibility']??'public')==='private';if($private&&!$privateAuthorized){$user=admin_user();if(!$user||!can('media.manage',$user)){http_response_code(403);header('Cache-Control: no-store');exit;}}
    if($m['is_bundled']){$file=ROOT.$m['storage_path'];$mime=$m['mime_type'];}else{$v=json_decode($m['variants'],true)?:[];$relative=$v[$variant]['path']??$m['storage_path'];if(!preg_match('~^[0-9]{4}/[0-9]{2}/[a-f0-9]{32}(?:-(?:original|thumb|medium|large))?\.(?:jpg|png|webp)$~',$relative)){http_response_code(404);exit;}$file=STORAGE.'/media/'.$relative;$mime=$v[$variant]['mime']??$m['mime_type'];}
    if(!is_file($file)||!in_array($mime,['image/jpeg','image/png','image/webp','image/x-icon','image/vnd.microsoft.icon'],true)){http_response_code(404);exit;}
    session_write_close();$etag='"'.hash_file('sha256',$file).'"';if(!$private)header('ETag: '.$etag);header('Cache-Control: '.($private?'private, no-store':'public, max-age=0, must-revalidate'));header('Content-Type: '.$mime);header('Content-Disposition: inline');header('X-Content-Type-Options: nosniff');
    if(!$private&&($_SERVER['HTTP_IF_NONE_MATCH']??'')===$etag){http_response_code(304);exit;}header('Content-Length: '.filesize($file));readfile($file);exit;
}
