<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/src/dialogue_translation_lines.php';
$cases=[
    ['Example: 1. She is reading a book. 2. They are playing football. 3. I am going to the store.', ['Example:', '1. She is reading a book.', '2. They are playing football.', '3. I am going to the store.']],
    ["1. She is reading a book.\n2. They are playing football.\n3. I am going to the store.", ['1. She is reading a book.','2. They are playing football.','3. I am going to the store.']],
    ["1.\nShe is reading a book.\n2.\nThey are playing football.", ['1. She is reading a book.','2. They are playing football.']],
    ['Dr. Smith is here. She is ready.', ['Dr. Smith is here.','She is ready.']],
    ['The price is 3.50 dollars.', ['The price is 3.50 dollars.']],
];
foreach($cases as [$source,$expected]){
    $actual=dialogue_translation_lines($source);
    if($actual!==$expected){fwrite(STDERR,json_encode($actual,JSON_UNESCAPED_UNICODE)."\n");exit(1);}
}
echo "Translation line tests passed.\n";
