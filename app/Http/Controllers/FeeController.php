<?php

namespace App\Http\Controllers;

use App\Http\Requests\PayFeeRequest;
use App\Http\Requests\StoreFeeRequest;
use App\Http\Resources\FeeResource;
use App\Http\Resources\MorosityReportResource;
use App\Models\Fee;
use App\Services\FeeService;

class FeeController extends Controller
{
    public function __construct(private FeeService $feeService)
    {
    }

    /**
     * Criar quotas mensais
     *
     * Gera quotas para todos os apartamentos de um mês/ano específicos.
     *
     * @group Fees
     * @authenticated
     *
     * @bodyParam year integer required Ano da quota. Example: 2026
     * @bodyParam month integer required Mês da quota. Example: 5
     * @bodyParam value number required Valor da quota. Example: 100.00
     */
    public function store(StoreFeeRequest $request)
    {
        $validatedData = $request->validated();
        $result = $this->feeService->createMonthlyFees($validatedData);

        return response()->json([
            'status' => 'success',
            'message' => 'Processo concluído com sucesso.',
            'created' => $result['created'],
            'skipped' => $result['skipped'],
            'fees' => FeeResource::collection($result['fees']),
        ], 201);
    }

    /**
     * Relatório de morosidade
     *
     * Retorna as quotas em atraso por apartamento.
     *
     * @group Fees
     * @authenticated
     */
    public function pending()
    {
        $report = $this->feeService->pendingReport();

        return response()->json([
            'status' => 'success',
            'message' => 'Relatório de morosidade gerado com sucesso.',
            'total_apartments_in_debt' => $report->count(),
            'report' => MorosityReportResource::collection($report),
        ], 200);
    }

    /**
     * Pagar quota
     *
     * Regista um pagamento para uma quota específica.
     *
     * @group Fees
     * @authenticated
     *
     * @urlParam fee required O ID da quota que será paga.
     * @bodyParam amount_paid number required Valor pago. Example: 50.00
     */
    public function pay(PayFeeRequest $request, Fee $fee)
    {
        // Só o dono do apartamento desta quota (ou um admin) pode pagar -> 403
        $this->authorize('pay', $fee);

        if ($fee->status === 'paid') {
            return response()->json([
                'status' => 'error',
                'message' => 'Esta quota já se encontra totalmente paga.',
            ], 400);
        }

        $validatedData = $request->validated();
        $fee = $this->feeService->pay($fee, $validatedData['amount_paid']);

        return response()->json([
            'status' => 'success',
            'message' => 'Pagamento registado com sucesso.',
            'fee' => new FeeResource($fee),
        ], 200);
    }
}
