<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecurringRun extends Model
{
    protected $fillable = ['recurring_template_id', 'run_date', 'journal_entry_id', 'reversal_date', 'reversal_entry_id'];

    protected $casts = ['run_date' => 'date', 'reversal_date' => 'date'];

    public function template()
    {
        return $this->belongsTo(RecurringTemplate::class, 'recurring_template_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function reversalEntry()
    {
        return $this->belongsTo(JournalEntry::class, 'reversal_entry_id');
    }
}
