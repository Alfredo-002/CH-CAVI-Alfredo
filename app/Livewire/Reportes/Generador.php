<?php

namespace App\Livewire\Reportes;

use App\Models\User;
use App\Support\Reportes\ReportesService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Generador extends Component
{
    public string $reportKey = '';
    public ?string $dateFrom = null;
    public ?string $dateTo = null;
    public string $filterId = '';

    public function mount(): void
    {
        $reports = app(ReportesService::class);
        $availableReports = $reports->availableReports($this->authenticatedUser());
        abort_if($availableReports === [], 403);

        $this->reportKey = (string) array_key_first($availableReports);
    }

    public function updatedReportKey(): void
    {
        app(ReportesService::class)->reportDefinition($this->authenticatedUser(), $this->reportKey);
        $this->dateFrom = null;
        $this->dateTo = null;
        $this->filterId = '';
    }

    public function downloadPdf(): StreamedResponse
    {
        $user = $this->authenticatedUser();
        $reports = app(ReportesService::class);
        $report = $reports->build($user, $this->reportKey, $this->filters());
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', public_path());
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view('reports.pdf', [
            'report' => $report,
            'logo' => 'data:image/jpeg;base64,'.base64_encode(
                file_get_contents(public_path('grupo-cavi-logo.jpg'))
            ),
        ])->render(), 'UTF-8');
        $dompdf->setPaper('letter', 'landscape');
        $dompdf->render();
        $content = $dompdf->output();
        $filename = Str::slug($report['gerencia'].'-'.$report['title'])
            .'-'.now()->format('Ymd-His')
            .'.pdf';

        return response()->streamDownload(
            static function () use ($content): void {
                echo $content;
            },
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'Cache-Control' => 'private, no-store, max-age=0',
            ],
        );
    }

    public function render()
    {
        $user = $this->authenticatedUser();
        $reports = app(ReportesService::class);
        $definition = $reports->reportDefinition($user, $this->reportKey);
        $options = $reports->filterOptions($user, $this->reportKey);

        return view('livewire.reportes.generador', [
            'reportOptions' => collect($reports->availableReports($user))
                ->mapWithKeys(fn (array $available, string $key): array => [
                    $key => $available['title'],
                ]),
            'definition' => $definition,
            'filterOptions' => $options,
            'preview' => $reports->preview($user, $this->reportKey, $this->filters()),
        ]);
    }

    private function filters(): array
    {
        return [
            'dateFrom' => $this->dateFrom,
            'dateTo' => $this->dateTo,
            'filterId' => $this->filterId,
        ];
    }

    private function authenticatedUser(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
