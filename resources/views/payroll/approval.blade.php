<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Approve payroll</title>
    <style>
        body { align-items: center; background: #f3f4f6; color: #1f2937; display: flex; font: 16px Arial, sans-serif; justify-content: center; margin: 0; min-height: 100vh; }
        main { background: #fff; border-radius: 12px; box-shadow: 0 8px 24px #00000014; max-width: 480px; padding: 2rem; width: calc(100% - 3rem); }
        h1 { color: #14532d; font-size: 1.5rem; margin-top: 0; }
        p { line-height: 1.5; }
        button { background: #15803d; border: 0; border-radius: 6px; color: #fff; cursor: pointer; font-size: 1rem; font-weight: 700; padding: .8rem 1rem; }
        button:hover { background: #166534; }
        .status { color: #64748b; font-size: .9rem; }
    </style>
</head>
<body>
    <main>
        <h1>Approve payroll and issue payslips?</h1>
        <p>Payroll period: {{ $payrollRun->period_start->toDateString() }} – {{ $payrollRun->period_end->toDateString() }}</p>
        <p>Employees in this run: {{ $payrollRun->items_count }}</p>
        <p class="status">Approval is final. Payslips will become visible to employees.</p>
        <form method="POST" action="{{ url('/api/payroll/runs/'.$payrollRun->id.'/approve') }}">
            @csrf
            <button type="submit">Confirm approval</button>
        </form>
    </main>
</body>
</html>
