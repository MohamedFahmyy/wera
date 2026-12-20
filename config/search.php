<?php

/*
| Product search tuning. Each line is a group of words that mean the same thing:
| searching any one of them also finds products named with the others.
| Mix English, Bangla and Banglish freely; add your own catalog terms here.
*/

return [
    'synonyms' => [
        ['mobile', 'phone', 'smartphone', 'মোবাইল', 'ফোন', 'mobail'],
        ['laptop', 'notebook', 'ল্যাপটপ', 'leptop'],
        ['charger', 'adapter', 'চার্জার', 'charjar'],
        ['headphone', 'headset', 'earphone', 'হেডফোন', 'ইয়ারফোন'],
        ['watch', 'ঘড়ি', 'ghori', 'ghodi'],
        ['shirt', 'শার্ট', 'sart'],
        ['tshirt', 't-shirt', 'টি-শার্ট', 'গেঞ্জি', 'genji'],
        ['pant', 'pants', 'trouser', 'প্যান্ট'],
        ['shoe', 'shoes', 'জুতা', 'juta'],
        ['saree', 'sari', 'শাড়ি', 'shari'],
        ['bag', 'ব্যাগ', 'beg'],
        ['rice', 'চাল', 'chal'],
        ['oil', 'তেল', 'tel'],
        ['fan', 'ফ্যান', 'pakha', 'পাখা'],
        ['fridge', 'refrigerator', 'ফ্রিজ'],
        ['tv', 'television', 'টিভি'],
        ['cover', 'case', 'কভার'],
    ],

    // Words shorter than this are not typo-corrected (too many false matches).
    'fuzzy_min_length' => 4,

    // Minutes the typo-correction vocabulary (words from product names) is cached.
    'vocabulary_ttl' => 60,
];
