<?php

return [
    'required' => ':attribute መሞላት አለበት።',
    'unique' => ':attribute ቀድሞውኑ ተጠቅሟል።',
    'numeric' => ':attribute ቁጥር መሆን አለበት።',
    'min' => [
        'numeric' => ':attribute ቢያንስ :min መሆን አለበት።',
        'string' => ':attribute ቢያንስ :min ቁምፊዎች መሆን አለበት።',
    ],
    'max' => [
        'numeric' => ':attribute ከ :max መብለጥ አይገባም።',
        'string' => ':attribute ከ :max ቁምፊዎች መብለጥ አይገባም።',
    ],
    'string' => ':attribute ጽሑፍ መሆን አለበት።',
    'in' => 'የተመረጠው :attribute ትክክል አይደለም።',
    'boolean' => ':attribute አዎ/አይ የሆነ መሆን አለበት።',
    'nullable' => ':attribute ባይኖርም ይችላል።',

    'attributes' => [
        'name' => 'ስም',
        'reference_code' => 'የክፍያ ኮድ',
        'meter_no' => 'የሜትር ቁጥር',
        'meter_inch' => 'የቆጣሪ መጠን',
        'phone' => 'ስልክ',
        'kebele' => 'ቀበሌ',
        'address' => 'አድራሻ',
        'status' => 'ሁኔታ',
        'customer_type' => 'የደንበኛ አይነት',
    ],
];
