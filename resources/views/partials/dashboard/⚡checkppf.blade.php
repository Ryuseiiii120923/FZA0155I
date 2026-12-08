<?php

use App\Services\Dashboard\PPFService;
use App\Services\Fifo\FifoService;
use App\Services\Helper\DashboardDraftService;
use App\Traits\HasNotifications;
use App\Traits\WithLoading;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Attributes\Locked;

new class extends Component
{
    use WithLoading;
    use HasNotifications;
    public int $ppf = 0;
    public string $partno = '';
    public string $lotno = '';
    public string $matno = '';
    public string $moldno = '';
    public string $shift = '';
    public string $opt = '';
    public int $expct = 0;
    public string $progressInsp = '';
    public bool $isShowAccept = true;
    public int $totalInspected = 0, $expected = 0;
    public bool $readonly = false;
    public string $action = "";
    public string $pressno = '';
    #[Locked]
    public string $currentPage = 'dashboard';
    #[Locked]
    public bool $pendingReadonly = false;

    #[On('confirm-ppf')]
    public function checkPPF(int $ppf = 0, int $encoder = 0, bool $readonly = false, string $action = '', bool $isDefectEncoding = false)
    {
        if ($isDefectEncoding === false) {
            if ($action != '') {
                $this->action = $action;
            }
            if ($this->action === '' && $this->currentPage != 'defect') {
                $this->notifyFail('Error', 'Please select action first.');
                return;
            }
        }

        $this->startLoading();
        $encoder = Auth::user()->社員CD;
        $this->ppf = ($ppf != 0) ? $ppf : $this->ppf;
        $result = app(PPFService::class)->fetchMainData($this->ppf, $this->action);
        if (isset($result['error'])) {
            $this->notifyFail('Error', $result['error']);
            $this->stopLoading();
            return;
        }
        $this->fill($result);
        $parts = explode('/', $result['progressInsp']);
        $this->totalInspected = (int)$parts[0];
        $this->expected = (int)$parts[1];
        $this->isShowAccept = ((int)$parts[0] === (int) $parts[1]) ? true : false;
        $this->syncDraft();

        // FIFO check — hihinto dito kung kailangan ng authorization
        $this->pendingReadonly = $readonly;
        if (!$this->passesFifo()) {
            $this->stopLoading();
            return;
        }

        $this->dispatch('ppf-checked', ppf: $this->ppf, encoder: $encoder);
        if ($encoder !== 0) {
            $this->dispatch('edit-ppf', ppf: $this->ppf, encoder: $encoder, readonly: $readonly);
        }
        $this->stopLoading();
    }

    protected function passesFifo(): bool
    {
        try {
            $result = app(FifoService::class)->check($this->ppf, $this->partno, $this->lotno);
        } catch (\Throwable $e) {
            $this->notifyFail('Error', $e->getMessage()); // VB: MsgBox(ex.Message)
            return false;
        }

        if ($result->needsOverride) {
            $this->dispatch(
                'open-fifo-auth',
                ppf: (string) $this->ppf,
                authMessage: "LotNo {$result->oldestLot} should be encoded first!"
            );
            return false;
        }

        return $result->passed;
    }

    #[On('fifo-authorized')]
    public function fifoAuthorized(int $ppf): void
    {
        $this->checkPPF(
            ppf: $ppf,
            readonly: $this->pendingReadonly,
            action: $this->action
        );
    }


    #[On('fifo-cancelled')]
    public function fifoCancelled(): void
    {
        $this->resetForm();
    }

    #[On('action-changed')]
    public function actionChanged(string $action)
    {
        $this->action = $action;
    }

    #[On('post-ppf')]
    public function checkPPFQR(string $ppf)
    {
        $this->ppf = (int) $ppf;
        $this->checkPPF(ppf: $this->ppf);
    }

    public function acceptProgressQty()
    {
        $excess = max($this->totalInspected - $this->expected, 0);
        $lack   = max($this->expected - $this->totalInspected, 0);

        $this->dispatch('progress-accepted', excssqty: $excess, lackqty: $lack, ppf: $this->ppf);
    }


    protected function syncDraft(): void
    {
        app(DashboardDraftService::class)->put($this->ppf, 'header', [
            'partno' => $this->partno,
            'lotno'  => $this->lotno,
            'matno'  => $this->matno,
            'moldno' => $this->moldno,
            'shift'  => $this->shift,
            'opt'    => $this->opt,
            'pressno' => $this->pressno ?? '',
            'expct'  => $this->expct,
            'totalInspected' => $this->totalInspected,
            'ppfno' => $this->ppf,
            'action' => $this->action
        ]);
    }

    public function mount(string $currentPage = 'dashboard'): void
    {
        $this->currentPage = $currentPage;
    }

    #[On('read-only')]
    public function readOnly(bool $readonly = false)
    {
        $this->readonly = $readonly;
    }

    #[On('reset-form')]
    public function resetForm(): void
    {
        $this->ppf = 0;
        $this->partno = $this->lotno = $this->matno = '';
        $this->moldno = $this->shift = $this->opt = '';
        $this->expct = 0;
        $this->progressInsp = '';
        $this->totalInspected = $this->expected = 0;
        $this->isShowAccept = true;
    }
};
?>



<div class="bg-white shadow-lg px-3 py-4 @if($readonly) opacity-50 cursor-not-allowed @endif" x-data="{ loading: false }">
    <livewire:partials::modal.fifo-auth-modal />
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-4">

        <!-- PPF Input (smaller width) -->
        <div class="flex flex-col mx-5 sm:mx-2">
            <label for="PPF" class="block text-md font-medium text-black mb-1">PPF</label>
            <input
                type="number"
                id="PPF"
                class="w-40 border border-black w-full rounded-md px-4 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                placeholder="Enter PPF"
                wire:model="ppf"
                @blur="
        $wire.set('ppf', parseInt($event.target.value) || 0).then(() => $wire.checkPPF())
    ">
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-4">
        <x-ui.dashboard.input-field
            id="PartNo"
            label="Part No"
            wire:model="partno"
            readonly />

        <x-ui.dashboard.input-field
            id="LotNo"
            label="Lot No"
            wire:model="lotno"
            readonly />

        <x-ui.dashboard.input-field
            id="expct"
            label="Expected Qty"
            wire:model="expct"
            readonly />

        <x-ui.dashboard.input-field
            id="MatNo"
            label="Mat No"
            wire:model="matno"
            readonly />

        <x-ui.dashboard.input-field
            id="MoldNo"
            label="Mold No"
            wire:model="moldno"
            readonly />
        <x-ui.dashboard.input-field
            id="PressNo"
            label="Press No"
            wire:model="pressno"
            readonly />


        <x-ui.dashboard.input-field
            id="shift"
            label="Shift"
            wire:model="shift"
            readonly />

        <x-ui.dashboard.input-field
            id="opt"
            label="Operator"
            wire:model="opt"
            readonly />
    </div>
</div>