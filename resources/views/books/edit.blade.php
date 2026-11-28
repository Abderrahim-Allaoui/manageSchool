@extends('layout')

@section('content')
    <h1>Modifier le livre</h1>
    <form method="POST" action="{{ route('books.update', $book->id) }}">
        @csrf
        @method('PUT')
        <div class="mb-3">
            <label for="title" class="form-label">Titre</label>
            <input type="text" class="form-control" id="title" name="title" value="{{ old('title', $book->title) }}" required maxlength="255">
        </div>
        <div class="mb-3">
            <label for="author" class="form-label">Auteur</label>
            <input type="text" class="form-control" id="author" name="author" value="{{ old('author', $book->author) }}" required maxlength="255">
        </div>
        <div class="mb-3">
            <label for="isbn" class="form-label">ISBN</label>
            <input type="text" class="form-control" id="isbn" name="isbn" value="{{ old('isbn', $book->isbn) }}" required maxlength="255">
        </div>
        <div class="mb-3">
            <label for="publisher" class="form-label">Éditeur</label>
            <input type="text" class="form-control" id="publisher" name="publisher" value="{{ old('publisher', $book->publisher) }}" required maxlength="255">
        </div>
        <div class="mb-3">
            <label for="year" class="form-label">Année</label>
            <input type="number" class="form-control" id="year" name="year" value="{{ old('year', $book->year) }}" required min="1" max="9999" step="1">
        </div>
        <div class="mb-3">
            <label for="copies" class="form-label">Copies</label>
            <input type="number" class="form-control" id="copies" name="copies" value="{{ old('copies', $book->copies) }}" required min="0" max="2147483647" step="1">
        </div>
        <button type="submit" class="btn btn-primary">Sauvegarder les modifications</button>
    </form>
@endsection
