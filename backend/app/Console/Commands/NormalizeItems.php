<?php

namespace App\Console\Commands;

use App\Models\Item;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class NormalizeItems extends Command
{
    protected $signature = 'items:normalize';

    protected $aliases = ['items:normalize-names'];

    protected $description = 'Convert stored Item master codes and names to uppercase';

    public function handle(): int
    {
        $includeCodes = $this->input->getFirstArgument() !== 'items:normalize-names';
        $limits = $includeCodes ? ['item_code' => 100, 'name' => 255] : ['name' => 255];

        try {
            DB::transaction(function () use ($includeCodes, $limits) {
                $fields = array_keys($limits);
                $items = DB::table('items')->select('id', ...$fields);
                $codes = [];
                $items->lockForUpdate()->chunkById(500, function ($rows) use (&$codes, $includeCodes, $limits) {
                    foreach ($rows as $item) {
                        foreach ($limits as $field => $limit) {
                            $value = $item->$field;
                            if (mb_check_encoding($value, 'UTF-8') === false || mb_strlen(Item::uppercase($value), 'UTF-8') > $limit) {
                                throw new RuntimeException("Item {$item->id} cannot be normalized within the existing {$field} column.");
                            }
                        }

                        if (! $includeCodes) {
                            continue;
                        }

                        $code = Item::uppercase($item->item_code);
                        if (isset($codes[$code])) {
                            throw new RuntimeException("Items {$codes[$code]} and {$item->id} would share Item Code {$code}.");
                        }
                        $codes[$code] = $item->id;
                    }
                });
                $items->chunkById(500, function ($rows) use ($fields) {
                    foreach ($rows as $item) {
                        $changes = [];
                        foreach ($fields as $field) {
                            $value = Item::uppercase($item->$field);
                            if ($value !== $item->$field) {
                                $changes[$field] = $value;
                            }
                        }

                        if ($changes !== []) {
                            DB::table('items')->where('id', $item->id)->update($changes);
                        }
                    }
                });
            });
        } catch (UniqueConstraintViolationException) {
            $this->error('Item Code normalization would create a duplicate under the database collation.');

            return self::FAILURE;
        } catch (RuntimeException $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        $this->info($includeCodes ? 'Item Codes and Names are uppercase.' : 'Item Names are uppercase.');

        return self::SUCCESS;
    }
}
