<div>
    <div class="content">
        <div class="container">
            <div class="page-title">
                <h3 class="text-info">{{ config('app.name') }} Nurses</h3>
            </div>
            <div class="box box-primary">
                <div class="box-body">
                    <p>Nurses are staff records with the position "nurse". Add or edit them on the
                        <a href="{{ route('employees') }}">Employees</a> page.</p>
                    <table width="100%" class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Qualification</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($nurses as $nurse)
                                <tr>
                                    <td>{{ $nurse->id }}</td>
                                    <td>{{ $nurse->name }}</td>
                                    <td>{{ $nurse->email }}</td>
                                    <td>{{ $nurse->phone }}</td>
                                    <td>{{ $nurse->qualification }}</td>
                                    <td>{{ ucfirst($nurse->status) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-muted">No nurses on staff yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    {{ $nurses->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
