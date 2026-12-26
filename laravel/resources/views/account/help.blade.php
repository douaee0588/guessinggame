@extends('layouts.module')

@section('content')
@foreach ($topics as [$title, $icon, $questions])
<section class="module-card"><h2>{!! module_icon($icon) !!}{{ $title }}</h2>
  @foreach ($questions as [$question, $answer])<details class="help-item"><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>@endforeach
</section>
@endforeach
<section class="module-card"><p>Vous n’avez pas trouvé ? <a href="{{ route('complaints.index') }}">Écrivez à l’équipe SYNKRA</a>.</p></section>
@endsection
