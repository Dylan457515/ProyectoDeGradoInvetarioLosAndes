<div class="flex space-x-2">
    <a href="{{ route('admin.identidades.edit', $identidade) }}" class="text-blue-500 hover:text-blue-700">
        <i class="fa-solid fa-pen-to-square"></i>
    </a>

    <form action="{{ route('admin.identidades.destroy', $identidade) }}" method="POST" class="delete-form inline-block">
        @csrf
        @method('DELETE')
        <button type="submit" class="text-red-500 hover:text-red-700">
            <i class="fa-solid fa-trash-can"></i>
        </button>
    </form>
</div>
