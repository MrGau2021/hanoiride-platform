<?php
/** Small ZIP store reader/writer; no Composer or ZipArchive extension required. Max 512 MB archive. */
final class DataZip {
    public static function write(string $destination,array $files): void {
        $out=fopen($destination,'xb');if(!$out)throw new RuntimeException('Cannot create archive');$central='';$count=0;
        try{foreach($files as $name=>$file){if(!self::safe($name)||!is_file($file))throw new RuntimeException('Invalid archive member');$size=filesize($file);if($size>268435456||ftell($out)+$size>536870912)throw new InvalidArgumentException('Backup quá lớn cho giới hạn 512 MB của shared hosting.');$offset=ftell($out);$crc=(int)hexdec(hash_file('crc32b',$file));$length=strlen($name);$time=0;$date=33;
            fwrite($out,pack('VvvvvvVVVvv',0x04034b50,20,2048,0,$time,$date,$crc,$size,$size,$length,0).$name);$in=fopen($file,'rb');stream_copy_to_stream($in,$out);fclose($in);
            $central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,2048,0,$time,$date,$crc,$size,$size,$length,0,0,0,0,0,$offset).$name;$count++;
        }$offset=ftell($out);fwrite($out,$central);fwrite($out,pack('VvvvvVVv',0x06054b50,0,0,$count,$count,strlen($central),$offset,0));}catch(Throwable $ex){fclose($out);@unlink($destination);throw $ex;}fclose($out);@chmod($destination,0600);
    }
    private static function safe(string $name): bool {return $name!==''&&!str_starts_with($name,'/')&&!str_contains($name,'..')&&!str_contains($name,'\\')&&!str_contains($name,':')&&!str_contains($name,"\0");}
    public static function read(string $file): array {
        $size=filesize($file);if($size<22||$size>536870912)throw new InvalidArgumentException('Kích thước backup không hợp lệ.');$in=fopen($file,'rb');fseek($in,max(0,$size-65557));$tail=stream_get_contents($in);$position=strrpos($tail,"PK\x05\x06");if($position===false)throw new InvalidArgumentException('ZIP không hợp lệ.');$end=unpack('vdisk/vstart/vdiskcount/vcount/Vlength/Voffset/vcomment',substr($tail,$position+4,18));
        if($end['disk']||$end['start']||$end['count']>5000||$end['offset']+$end['length']>$size)throw new InvalidArgumentException('ZIP đa đĩa/ZIP64 hoặc quá nhiều file không được hỗ trợ.');
        fseek($in,$end['offset']);$members=[];$total=0;
        for($n=0;$n<$end['count'];$n++){
            $header=fread($in,46);if(strlen($header)!==46||substr($header,0,4)!=="PK\x01\x02")throw new InvalidArgumentException('ZIP central directory lỗi.');$m=unpack('vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vsize/vname/vextra/vcomment/vdisk/vinternal/Vexternal/Voffset',substr($header,8));$name=fread($in,$m['name']);fseek($in,$m['extra']+$m['comment'],SEEK_CUR);
            $total+=$m['size'];if(!self::safe($name)||isset($members[$name])||$m['flags']&1||!in_array($m['method'],[0,8],true)||$m['size']>268435456||$m['size']>$m['compressed']*200+1048576||$total>536870912||$m['offset']+$m['compressed']>$size)throw new InvalidArgumentException('ZIP chứa đường dẫn hoặc dung lượng không an toàn.');$members[$name]=$m;
        }
        fclose($in);return $members;
    }
    public static function extractMember(string $archive,string $name,array $entry,string $destination): void {
        $in=fopen($archive,'rb');fseek($in,$entry['offset']);$header=fread($in,30);if(strlen($header)!==30||substr($header,0,4)!=="PK\x03\x04")throw new InvalidArgumentException('ZIP local header lỗi.');$sizes=unpack('vname/vextra',substr($header,26));$actual=fread($in,$sizes['name']);if($actual!==$name)throw new InvalidArgumentException('Tên ZIP member không khớp.');fseek($in,$sizes['extra'],SEEK_CUR);
        $out=fopen($destination,'xb');if(!$out)throw new RuntimeException('Cannot extract backup');$crc=hash_init('crc32b');$written=0;$remaining=$entry['compressed'];$inflate=$entry['method']===8?inflate_init(ZLIB_ENCODING_RAW):null;
        try{while($remaining>0){$chunk=fread($in,min(65536,$remaining));if($chunk===''||$chunk===false)throw new InvalidArgumentException('Backup bị cắt ngắn.');$remaining-=strlen($chunk);$data=$inflate?inflate_add($inflate,$chunk,$remaining===0?ZLIB_FINISH:ZLIB_SYNC_FLUSH):$chunk;if($data===false)throw new InvalidArgumentException('Không giải nén được backup.');$written+=strlen($data);if($written>$entry['size']||$written>268435456)throw new InvalidArgumentException('Backup vượt giới hạn giải nén.');hash_update($crc,$data);fwrite($out,$data);}
            if($written!==$entry['size']||(int)hexdec(hash_final($crc))!==(int)$entry['crc'])throw new InvalidArgumentException('Checksum ZIP không khớp.');
        }catch(Throwable $ex){fclose($out);fclose($in);@unlink($destination);throw $ex;}fclose($out);fclose($in);@chmod($destination,0600);
    }
}
