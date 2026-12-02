<?php
declare(strict_types=1);
/** Bundled concept studies are whitelisted locally and never override administrator uploads. */
function concept_gallery(string $id):array {
 $data=json_decode((string)file_get_contents(ROOT_DIR.'/seeds/concept-galleries.json'),true,512,JSON_THROW_ON_ERROR);$items=$data[$id]??[];
 return array_values(array_filter($items,fn($item)=>is_string($item['file']??null)&&preg_match('~^assets/images/[a-z0-9-]+\.webp$~',$item['file'])&&is_file(ROOT_DIR.'/'.$item['file'])));
}
