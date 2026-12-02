<?php

return [

    'dashboard' => [
        'steps' => [
            ['target' => 'sidebar',       'title' => 'Your menu',            'body' => 'Switch between the Dashboard, Expenses, Analytics and Settings from here. Logout is at the bottom.'],
            ['target' => 'quick-expense', 'title' => 'Quick expense',        'body' => 'Log an expense in a few taps: type the amount on the keypad, pick a category and choose the wallet you paid from. Your keyboard works too.'],
            ['target' => 'today-card',    'title' => 'Transactions today',   'body' => 'How many purchases you have logged today and how much you spent in total.'],
            ['target' => 'money-card',    'title' => 'Money on hand',        'body' => 'The combined balance of all your wallets. It goes down when you log an expense, up when you add money, and turns red if it drops below zero.'],
            ['target' => 'month-card',    'title' => 'Spent this month',     'body' => 'Everything you have spent so far this month. The arrow compares it with last month: red and up means you are spending more, green and down means less.'],
            ['target' => 'today-table',   'title' => "Today's transactions", 'body' => 'Every purchase from today with its time, category tags, wallet and amount. Use All expenses to see your full history.'],
            ['target' => 'breakdown',     'title' => 'Expense breakdown',    'body' => 'Each bubble is a category. The bigger the bubble, the bigger its share of this month\'s spending, with the percentage printed on it. Hover a bubble to see the exact amount.'],
            ['target' => 'wallets',       'title' => 'Wallets',              'body' => 'Keep track of where your money is: cash, bank, e-wallet or card. Press the green + to add money (like your salary) and the pencil to edit or delete a wallet.'],
            ['target' => 'chat',          'title' => 'Ask ExpenseIQ',        'body' => 'Open the chat to ask about your spending, for example "Which category do I spend the most on?" It only sees your own data.'],
        ],
    ],

    'expenses' => [
        'steps' => [
            ['target' => 'scan-receipt',    'title' => 'Scan a receipt',        'body' => 'Choose a photo of a receipt. It is read on your device and only the text is sent to the AI, which fills in the title, date, items and categories. You review everything before saving.'],
            ['target' => 'expense-details', 'title' => 'Title, date and wallet', 'body' => 'Name the purchase (for example SM Supermarket), set the date and choose the wallet the money comes from. Saving subtracts the total from that wallet.'],
            ['target' => 'expense-items',   'title' => 'Items',                 'body' => 'Add one row per item, each with its own category and amount. The AI suggests a category when you finish typing an item name, and you can type a new category if yours is not listed. The total updates as you go.'],
            ['target' => 'expense-save',    'title' => 'Save',                  'body' => 'Save Expense records the purchase and updates your wallet. Cancel discards what you typed.'],
            ['target' => 'expense-records', 'title' => 'Expense record',        'body' => 'Every purchase you have logged. The pen edits one and the trash deletes it. Wallet balances are adjusted automatically.'],
        ],
    ],

    'reports' => [
        'steps' => [
            ['target' => 'year-select',       'title' => 'Pick a year',          'body' => 'Choose which year the calendar and the category charts show.'],
            ['target' => 'export',            'title' => 'Export',               'body' => 'Download your data for a date range, optionally for one category, as a CSV spreadsheet or a PDF report.'],
            ['target' => 'spending-calendar', 'title' => 'Spending calendar',    'body' => 'One square per day. The darker the square, the more you spent that day. Hover a square to see the exact amount.'],
            ['target' => 'spending-trends',   'title' => 'Trends and patterns',  'body' => 'Line charts of your daily spending (last 30 days) and weekly spending (last 12 weeks), with the total, average, highest and lowest.'],
            ['target' => 'category-breakdown', 'title' => 'Spending by category', 'body' => 'Left: your total per category for the year. Right: each month split by category. Hover a category to highlight it in both charts, click it to hide or show it.'],
        ],
    ],

];